<?php
/**
 * Gestion de l'authentification
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Si déjà connecté, rediriger vers le dashboard approprié
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('../admin/dashboard.php');
    } else {
        redirect('../pharmacien/dashboard.php');
    }
}

// Traitement du formulaire de connexion
$error = '';
$login = '';
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = clean($_POST['login'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $role = clean($_POST['role'] ?? 'admin');
    
    // Validation
    if (empty($loginInput) || empty($motDePasse)) {
        setFlash('error', 'Veuillez remplir tous les champs.');
        // Ne pas garder le login en cas d'erreur
        $login = '';
    } else {
        try {
            $pdo = getDB();
            
            // Rechercher l'utilisateur
            $stmt = $pdo->prepare("
                SELECT * FROM utilisateurs 
                WHERE login = ? AND role = ? AND statut = 'actif'
            ");
            $stmt->execute([$loginInput, $role]);
            $user = $stmt->fetch();
            
            if ($user && verifyPassword($motDePasse, $user['mot_de_passe'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];
                $_SESSION['user_email'] = $user['email'];
                // Priorité à photo_profil, sinon photo (legacy)
                $_SESSION['user_photo'] = !empty($user['photo_profil']) ? $user['photo_profil'] : $user['photo'];
                
                // Charger les permissions
                $_SESSION['acces_remb_client'] = $user['acces_remb_client'] ?? 0;
                $_SESSION['acces_remb_facture'] = $user['acces_remb_facture'] ?? 0;
                $_SESSION['acces_remb_manuel'] = $user['acces_remb_manuel'] ?? 0;
                
                // Enregistrer l'activité
                logActivity($user['id'], 'connexion', 'auth', 'Connexion réussie');
                
                // Rediriger vers le dashboard approprié
                if ($role === 'admin') {
                    redirect('../admin/dashboard.php');
                } else {
                    redirect('../pharmacien/dashboard.php');
                }
            } else {
                setFlash('error', 'Identifiant ou mot de passe incorrect.');
                logActivity(null, 'tentative_connexion_echouee', 'auth', "Login: $loginInput, Role: $role");
                // Vider le champ login pour qu'on retape
                $login = '';
            }
            
        } catch (Exception $e) {
            setFlash('error', 'Une erreur est survenue. Veuillez réessayer.');
            error_log("Erreur de connexion: " . $e->getMessage());
            // Vider le champ login en cas d'erreur
            $login = '';
        }
    }
    
    // Recharger la page pour afficher le message flash
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
    }
}

// Afficher la vue
require_once 'login.view.php';

