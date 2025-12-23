<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Check Admin Access
if (!isLoggedIn() || !isAdmin()) {
    die("Accès refusé.");
}

$pdo = getDB();

echo "<h2>Mise à jour du schéma de base de données</h2>";
echo "<ul>";

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM clients LIKE 'date_naissance'");
    $exists = $stmt->fetch();

    if (!$exists) {
        $pdo->exec("ALTER TABLE clients ADD COLUMN date_naissance DATE AFTER prenom");
        echo "<li style='color:green'>Succès : Colonne 'date_naissance' ajoutée à la table 'clients'.</li>";
    } else {
        echo "<li style='color:orange'>Info : La colonne 'date_naissance' existe déjà.</li>";
    }

} catch (PDOException $e) {
    echo "<li style='color:red'>Erreur : " . htmlspecialchars($e->getMessage()) . "</li>";
}

echo "</ul>";
echo "<p><a href='remboursements.php' style='display:inline-block; padding:10px 20px; background:#059669; color:white; text-decoration:none; border-radius:5px;'>Retourner aux Remboursements</a></p>";
?>
