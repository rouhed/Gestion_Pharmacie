<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Check Admin Access
if (!isLoggedIn() || !isAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

$pdo = getDB();
$sqlFile = '../fix_client_duplicates.sql';

if (!file_exists($sqlFile)) {
    die("Erreur : Le fichier SQL '$sqlFile' est introuvable.");
}

$sqlWithComments = file_get_contents($sqlFile);

// Remove comments to avoid issues with some parsers, 
// though PDO usually handles valid SQL with comments fine if multiple statements are enabled.
// We will split by semicolon to be safe and execute statement by statement.

// Remove comments
$sql = preg_replace('/--.*$/m', '', $sqlWithComments);
$sql = preg_replace('/^#.*$/m', '', $sql);

// Split into statements
$statements = array_filter(array_map('trim', explode(';', $sql)));

echo "<h2>Correction de la Base de Données</h2>";
echo "<ul>";

$success = true;

foreach ($statements as $stmt) {
    if (!empty($stmt)) {
        try {
            // Skip USE command if DB is already selected in config, but running it is harmless usually
            $pdo->exec($stmt);
            echo "<li style='color:green'>Succès : " . htmlspecialchars(substr($stmt, 0, 50)) . "...</li>";
        } catch (PDOException $e) {
            echo "<li style='color:red'>Erreur : " . htmlspecialchars($e->getMessage()) . "</li>";
            echo "<pre>" . htmlspecialchars($stmt) . "</pre>";
            $success = false;
        }
    }
}

echo "</ul>";

if ($success) {
    echo "<h3 style='color:green'>Opération terminée avec succès !</h3>";
    echo "<p>Les doublons ont été fusionnés.</p>";
    echo "<a href='remboursements.php' style='display:inline-block; padding:10px 20px; background:#059669; color:white; text-decoration:none; border-radius:5px;'>Retourner aux Remboursements</a>";
} else {
    echo "<h3 style='color:red'>Des erreurs sont survenues.</h3>";
}
?>
