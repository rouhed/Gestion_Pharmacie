<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}

$client = $input['client'] ?? [];
$items = $input['items'] ?? [];
$payment = $input['payment'] ?? [];

if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Le panier est vide']);
    exit;
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    // 1. Handle Client
    $clientId = null;
    
    if (!empty($client['nom'])) {
        $stmtClient = $pdo->prepare("INSERT INTO clients (nom, prenom, telephone, type_client) VALUES (?, ?, ?, 'particulier')");
        $stmtClient->execute([
            $client['nom'],
            $client['prenom'] ?? '',
            $client['telephone'] ?? ''
        ]);
        $clientId = $pdo->lastInsertId();
    } else {
        $clientId = null; // Anonymous sale
    }

    // 2. Generate Invoice Number - Simple et efficace
    $year = date('Y');
    $stmtNum = $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero_facture, '-', -1) AS UNSIGNED)), 0) as last_num FROM ventes WHERE numero_facture LIKE 'CHU-$year-%'");
    $lastNum = $stmtNum->fetch(PDO::FETCH_ASSOC)['last_num'];
    $newNumInt = $lastNum + 1;
    $invoiceNum = sprintf("CHU-%s-%07d", $year, $newNumInt);

    // 3. Create Sale (Vente)
    $totalAmount = 0;
    
    // Calculer le total avec les prix de la base de données
    foreach ($items as $item) {
        $stmtProduct = $pdo->prepare("SELECT prix_vente, nom_produit FROM produits WHERE id = ?");
        $stmtProduct->execute([$item['id']]);
        $productDB = $stmtProduct->fetch();

        if (!$productDB) {
            throw new Exception("Produit introuvable: " . $item['name']);
        }

        $totalAmount += $productDB['prix_vente'] * $item['quantity'];
    }

    $stmtVente = $pdo->prepare("
        INSERT INTO ventes (
            numero_facture, 
            client_id, 
            pharmacien_id, 
            montant_total, 
            montant_paye, 
            mode_paiement, 
            statut_paiement
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $modePaiement = $payment['mode'] ?? 'espece';
    $montantPaye = $payment['amount'] ?? $totalAmount;
    $statutPaiement = ($montantPaye >= $totalAmount) ? 'paye' : 'partiel';
    
    $stmtVente->execute([
        $invoiceNum,
        $clientId,
        $_SESSION['user_id'], // current user
        $totalAmount,
        $montantPaye,
        $modePaiement,
        $statutPaiement
    ]);
    
    $venteId = $pdo->lastInsertId();

    // 4. Insert Details - Les triggers mettront à jour le stock automatiquement
    $stmtDetail = $pdo->prepare("
        INSERT INTO details_vente (vente_id, produit_id, nom_produit, quantite, prix_unitaire, prix_total)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {
        $stmtProduct = $pdo->prepare("SELECT nom_produit, prix_vente FROM produits WHERE id = ?");
        $stmtProduct->execute([$item['id']]);
        $prod = $stmtProduct->fetch();

        $subtotal = $prod['prix_vente'] * $item['quantity'];
        
        $stmtDetail->execute([
            $venteId,
            $item['id'],
            $prod['nom_produit'],
            $item['quantity'],
            $prod['prix_vente'],
            $subtotal
        ]);
    }

    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Vente enregistrée avec succès',
        'sale_id' => $venteId,
        'invoice_num' => $invoiceNum
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Sale Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la vente: ' . $e->getMessage()]);
}
