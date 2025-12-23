<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$term = trim($_GET['term'] ?? '');

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

$pdo = getDB();

try {
            SELECT id, nom, prenom, entreprise 
            FROM clients 
            WHERE nom LIKE :term 
               OR IFNULL(prenom, '') LIKE :term 
               OR CONCAT(nom, ' ', IFNULL(prenom, '')) LIKE :term
               OR CONCAT(IFNULL(prenom, ''), ' ', nom) LIKE :term
               OR entreprise LIKE :term
            ORDER BY nom ASC 
            LIMIT 15";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':term' => "%$term%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($results);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
