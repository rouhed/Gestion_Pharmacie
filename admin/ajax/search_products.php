<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$query = $_GET['q'] ?? '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDB();
    
    $sql = "SELECT 
                id,
                code_produit,
                nom_produit,
                prix_vente,
                quantite_stock,
                unite_mesure
            FROM produits
            WHERE (nom_produit LIKE ? OR code_produit LIKE ?)
            AND quantite_stock > 0
            ORDER BY nom_produit ASC
            LIMIT 10";
    
    $searchTerm = '%' . $query . '%';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$searchTerm, $searchTerm]);
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($products);
    
} catch (PDOException $e) {
    error_log("Search Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de base de données']);
}
