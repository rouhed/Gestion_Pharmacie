<?php
/**
 * Script pour créer la table stock_email_log
 * Exécuter une seule fois
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

try {
    // Créer la table stock_email_log
    $sql = "
        CREATE TABLE IF NOT EXISTS stock_email_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            produit_id INT NOT NULL,
            fournisseur_email VARCHAR(255) NOT NULL,
            sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            subject VARCHAR(500),
            message TEXT,
            FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
            INDEX idx_produit_date (produit_id, sent_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    
    $pdo->exec($sql);
    
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Création Table Email Log</title>
        <script src='https://cdn.tailwindcss.com'></script>
        <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
    </head>
    <body class='bg-gray-100 p-8'>
        <div class='max-w-2xl mx-auto bg-white rounded-xl shadow-lg p-8'>
            <div class='text-center'>
                <div class='mb-4'>
                    <i class='fas fa-check-circle text-green-500 text-6xl'></i>
                </div>
                <h1 class='text-2xl font-bold text-gray-800 mb-4'>Table créée avec succès !</h1>
                <p class='text-gray-600 mb-6'>La table <code class='bg-gray-100 px-2 py-1 rounded'>stock_email_log</code> a été créée dans la base de données.</p>
                <p class='text-sm text-gray-500 mb-8'>Vous pouvez maintenant utiliser la fonctionnalité d'envoi d'email avec suivi des envois.</p>
                <a href='stock.php' class='inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg transition'>
                    <i class='fas fa-arrow-left mr-2'></i> Retour au Stock
                </a>
            </div>
        </div>
    </body>
    </html>";
    
} catch (PDOException $e) {
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Erreur</title>
        <script src='https://cdn.tailwindcss.com'></script>
        <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
    </head>
    <body class='bg-gray-100 p-8'>
        <div class='max-w-2xl mx-auto bg-white rounded-xl shadow-lg p-8'>
            <div class='text-center'>
                <div class='mb-4'>
                    <i class='fas fa-exclamation-triangle text-yellow-500 text-6xl'></i>
                </div>
                <h1 class='text-2xl font-bold text-gray-800 mb-4'>Information</h1>
                <p class='text-gray-600 mb-6'>" . htmlspecialchars($e->getMessage()) . "</p>
                <p class='text-sm text-gray-500 mb-8'>Si la table existe déjà, c'est normal. Vous pouvez continuer.</p>
                <a href='stock.php' class='inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition'>
                    <i class='fas fa-arrow-left mr-2'></i> Retour au Stock
                </a>
            </div>
        </div>
    </body>
    </html>";
}
