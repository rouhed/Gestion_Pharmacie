<?php
/**
 * Fonctions utilitaires
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Vérifier si l'utilisateur est admin
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

/**
 * Vérifier si l'utilisateur est pharmacien
 */
function isPharmacien() {
    return isLoggedIn() && $_SESSION['user_role'] === 'pharmacien';
}

/**
 * Vérifier si l'utilisateur a accès aux remboursements
 * @param string|null $type 'client', 'facture', 'manuel', or null for ANY
 */
function canAccessReimbursement($type = null) {
    if (!isLoggedIn()) return false;
    if (isAdmin()) return true; // Admin has full access
    
    // Check permission based on type
    if ($type === 'client') {
        return !empty($_SESSION['acces_remb_client']);
    }
    if ($type === 'facture') {
        return !empty($_SESSION['acces_remb_facture']);
    }
    if ($type === 'manuel') {
        return !empty($_SESSION['acces_remb_manuel']);
    }
    
    // If no type specified, return true if they have AT LEAST ONE permission
    // This is useful for showing the main sidebar menu
    return !empty($_SESSION['acces_remb_client']) || 
           !empty($_SESSION['acces_remb_facture']) || 
           !empty($_SESSION['acces_remb_manuel']);
}

function getReimbursementLink() {
    if (isAdmin()) return 'remboursements.php';
    // Simple logic: return filename. Context handles directory.
    if (canAccessReimbursement('client')) return 'remboursements.php';
    if (canAccessReimbursement('facture')) return 'remboursements_facture.php';
    if (canAccessReimbursement('manuel')) return 'remboursements_manuel.php';
    return 'remboursements.php'; // Default fallback
}


/**
 * Rediriger vers une page
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Nettoyer les données d'entrée
 */
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Formater un montant
 */
function formatMontant($montant, $devise = true) {
    $formatted = number_format($montant, 2, ',', ' ');
    return $devise ? $formatted . ' ' . CURRENCY : $formatted;
}

/**
 * Formater une date
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return '-';
    }
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    
    $dateFormatted = date($format, $timestamp);
    
    // Traduction simple pour le français si demandé (détecté par le format contenant des mots)
    if (strpos($format, 'l') !== false || strpos($format, 'F') !== false || strpos($format, 'M') !== false) {
        $english_days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
        $french_days = array('Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche');
        $english_months = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
        $french_months = array('Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre');
        
        $dateFormatted = str_replace($english_months, $french_months, $dateFormatted);
        $dateFormatted = str_replace($english_days, $french_days, $dateFormatted);
    }
    
    return $dateFormatted;
}

/**
 * Formater une date et heure
 */
function formatDateTime($datetime) {
    return formatDate($datetime, 'd/m/Y H:i');
}

/**
 * Générer un message flash
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

/**
 * Afficher et supprimer le message flash
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Hasher un mot de passe
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Vérifier un mot de passe
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Enregistrer une activité
 */
function logActivity($userId, $action, $module, $description = '') {
    try {
        $pdo = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $pdo->prepare("
            INSERT INTO logs_activites (utilisateur_id, action, module, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$userId, $action, $module, $description, $ip, $userAgent]);
    } catch (Exception $e) {
        // Log silencieusement en cas d'erreur
        error_log("Erreur log activité: " . $e->getMessage());
    }
}

/**
 * Obtenir un paramètre système
 */
function getParam($key, $default = null) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT valeur FROM parametres_systeme WHERE cle = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['valeur'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Définir un paramètre système
 */
function setParam($key, $value, $description = '') {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            INSERT INTO parametres_systeme (cle, valeur, description)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE valeur = ?, description = ?
        ");
        $stmt->execute([$key, $value, $description, $value, $description]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Échapper pour SQL LIKE
 */
function escapeLike($string) {
    return str_replace(['%', '_'], ['\%', '\_'], $string);
}

/**
 * Pagination helper
 */
function getPagination($totalItems, $currentPage = 1, $itemsPerPage = ITEMS_PER_PAGE) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;
    
    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'items_per_page' => $itemsPerPage,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}
