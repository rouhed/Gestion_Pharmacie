<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Only admin should run this
if (!isLoggedIn() || !isAdmin()) {
    die("Accès refusé. Veuillez vous connecter en tant qu'administrateur.");
}

try {
    $pdo = getDB();
    
    echo "<h1>Correction de la Base de Données</h1>";
    
    // 1. Drop old trigger
    echo "Suppression de l'ancien trigger 'after_update_produit_stock'... ";
    $pdo->exec("DROP TRIGGER IF EXISTS after_update_produit_stock");
    echo "<span style='color:green'>OK</span><br>";
    
    // 2. Create new trigger
    // Note: PDO exec doesn't need DELIMITER
    echo "Création du nouveau trigger 'before_update_produit_stock'... ";
    
    $sql = "
    CREATE TRIGGER before_update_produit_stock
    BEFORE UPDATE ON produits
    FOR EACH ROW
    BEGIN
        -- Mise à jour du statut directement dans la ligne en cours de modification
        IF NEW.quantite_stock <= 0 THEN
            SET NEW.statut = 'rupture';
        ELSEIF NEW.quantite_stock <= NEW.seuil_alerte THEN
            SET NEW.statut = 'alerte';
        ELSEIF NEW.date_expiration < CURDATE() THEN
            SET NEW.statut = 'expire';
        ELSE
            SET NEW.statut = 'disponible';
        END IF;
    END
    ";
    
    $pdo->exec($sql);
    echo "<span style='color:green'>OK</span><br>";
    
    echo "<br><strong>Succès ! Le problème de base de données est corrigé.</strong>";
    echo "<br><a href='ventes.php'>Retourner aux Ventes</a>";

} catch (PDOException $e) {
    echo "<br><span style='color:red'>Erreur : " . $e->getMessage() . "</span>";
}
