<?php
/**
 * Configuration de la base de données
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

// Paramètres de connexion
// IMPORTANT : Modifiez ces valeurs avec celles fournies par Infinity Free (ou votre hébergeur)
define('DB_HOST', 'localhost'); // Souvent 'sqlXXX.infinityfree.com'
define('DB_NAME', 'chu');       // Souvent 'if0_3456789_chu'
define('DB_USER', 'root');      // Votre nom d'utilisateur Cpanel/DB
define('DB_PASS', '');          // Votre mot de passe Cpanel/DB
define('DB_CHARSET', 'utf8mb4');

// Connexion PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// Fonction pour obtenir la connexion
function getDB() {
    global $pdo;
    return $pdo;
}
