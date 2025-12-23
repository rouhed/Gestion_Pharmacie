<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé']);
    exit;
}

$produit_id = intval($_GET['produit_id'] ?? 0);

if (!$produit_id) {
    echo json_encode(['error' => 'ID produit manquant']);
    exit;
}

try {
    $pdo = getDB();
    
    // Chercher le dernier email envoyé pour ce produit (dans les 30 derniers jours)
    $stmt = $pdo->prepare("
        SELECT fournisseur_email, sent_at, subject
        FROM stock_email_log
        WHERE produit_id = ? AND sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY sent_at DESC
        LIMIT 1
    ");
    $stmt->execute([$produit_id]);
    $lastEmail = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lastEmail) {
        echo json_encode([
            'found' => true,
            'email' => $lastEmail['fournisseur_email'],
            'sent_at' => $lastEmail['sent_at'],
            'subject' => $lastEmail['subject'],
            'days_ago' => floor((time() - strtotime($lastEmail['sent_at'])) / 86400)
        ]);
    } else {
        echo json_encode(['found' => false]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
