<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$action = $_GET['action'] ?? '';
$pdo = getDB();

try {
    if ($action === 'client_items') {
        $client_id = $_GET['client_id'] ?? 0;
        
        $sql = "
            SELECT dv.id, v.date_vente, v.numero_facture, 
                   dv.nom_produit, dv.quantite, dv.prix_unitaire, dv.prix_total
            FROM ventes v
            JOIN details_vente dv ON v.id = dv.vente_id
            WHERE v.client_id = ?
            ORDER BY v.numero_facture DESC, v.date_vente DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$client_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['items' => $items]);
    }
    
    elseif ($action === 'invoice_items') {
        $invoice_num = $_GET['invoice_num'] ?? '';
        
        $sql = "
            SELECT dv.id, v.date_vente, v.numero_facture, 
                   dv.nom_produit, dv.quantite, dv.prix_unitaire, dv.prix_total
            FROM ventes v
            JOIN details_vente dv ON v.id = dv.vente_id
            WHERE v.numero_facture = ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$invoice_num]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($items)) {
            echo json_encode(['error' => 'Facture introuvable ou vide']);
        } else {
            echo json_encode(['items' => $items]);
        }
    }
    
    else {
        echo json_encode(['error' => 'Action invalide']);
    }

} catch (Exception $e) {
    echo json_encode(['error' => 'Erreur: ' . $e->getMessage()]);
}
