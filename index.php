<?php
/**
 * Page d'accueil - Redirection vers login
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once 'config/config.php';

// Rediriger vers la page de connexion
header('Location: auth/login.php');
exit();
