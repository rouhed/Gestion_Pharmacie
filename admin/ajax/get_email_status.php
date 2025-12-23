<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé']);
    exit;
}

try {
    $pdo = getDB();
    
    // Récupérer tous les produits qui ont reçu un email dans les 30 derniers jours
    $stmt = $pdo->query("
        SELECT DISTINCT produit_id
        FROM stock_email_log
        WHERE sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    
    $productIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'product_ids' => $productIds
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
