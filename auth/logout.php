<?php
/**
 * Déconnexion
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Enregistrer la déconnexion
if (isLoggedIn()) {
    logActivity($_SESSION['user_id'], 'deconnexion', 'auth', 'Déconnexion');
}

// Détruire la session
session_unset();
session_destroy();

// Rediriger vers la page de connexion
redirect('login.php');
