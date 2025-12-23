<?php
/**
 * Configuration générale du système
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fuseau horaire
date_default_timezone_set('Indian/Antananarivo');

// Constantes de l'application
define('APP_NAME', 'CHU Pharmacie');
define('APP_FULL_NAME', 'HOPITAL CHU PZAGA ANDROVA');
define('APP_CITY', 'Mahajanga');
define('APP_VERSION', '1.0.0');

// Chemins
define('BASE_PATH', dirname(__DIR__));
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOADS_PATH', BASE_PATH . '/uploads');

// URLs
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$baseUrl = $protocol . '://' . $host . '/chu';
define('BASE_URL', $baseUrl);
define('ASSETS_URL', BASE_URL . '/assets');

// Paramètres de sécurité
define('PASSWORD_MIN_LENGTH', 6);
define('SESSION_LIFETIME', 7200); // 2 heures

// Devise
define('CURRENCY', 'Ar');
define('CURRENCY_SYMBOL', 'Ar');

// Pagination
define('ITEMS_PER_PAGE', 20);

// Requis: base de données
require_once __DIR__ . '/database.php';
