<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$saleId = $input['sale_id'] ?? 0;

if (!$saleId) {
    echo json_encode(['success' => false, 'message' => 'ID de vente invalide']);
    exit;
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    // 1. Get sale details to restore stock
    $stmtItems = $pdo->prepare("SELECT produit_id, quantite, nom_produit FROM details_vente WHERE vente_id = ?");
    $stmtItems->execute([$saleId]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        throw new Exception("Vente introuvable ou déjà annulée.");
    }

    // 2. Get invoice number for logging
    $stmtSale = $pdo->prepare("SELECT numero_facture FROM ventes WHERE id = ?");
    $stmtSale->execute([$saleId]);
    $invoiceNum = $stmtSale->fetchColumn();

    // 3. Restore stock and log movement
    $stmtUpdateStock = $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock + ? WHERE id = ?");
    $stmtLog = $pdo->prepare("INSERT INTO mouvements_stock (produit_id, type_mouvement, quantite, reference_document, date_mouvement) VALUES (?, 'entree', ?, ?, NOW())");

    foreach ($items as $item) {
        // Restore stock
        $stmtUpdateStock->execute([$item['quantite'], $item['produit_id']]);

        // Log movement (cancellation is effectively an 'entree' back to stock)
        $stmtLog->execute([
            $item['produit_id'],
            $item['quantite'],
            "ANNULATION " . $invoiceNum
        ]);
        
        // Note: The BEFORE UPDATE trigger on produits will automatically update the status (disponible/rupture)
    }

    // 4. Delete Sale Records (Cascade will handle details if configured, but let's be safe/explicit if needed or rely on FK)
    // Check FK setup: details_vente has ON DELETE CASCADE usually.
    // Let's delete from details first just to be sure if cascade isn't set, though verified earlier schema said CASCADE.
    // Schema viewed: FOREIGN KEY (vente_id) REFERENCES ventes(id) ON DELETE CASCADE
    
    $stmtDelete = $pdo->prepare("DELETE FROM ventes WHERE id = ?");
    $stmtDelete->execute([$saleId]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Vente annulée et stock restauré avec succès.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Cancel Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
