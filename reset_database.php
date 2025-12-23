<?php
/**
 * Script de Réinitialisation de la Base de Données
 * Garde uniquement l'admin et vide toutes les données
 * ATTENTION: Cette action est IRRÉVERSIBLE !
 */

require_once 'config/config.php';

// Vérifier que c'est bien ce qu'on veut
echo "=== RÉINITIALISATION BASE DE DONNÉES ===\n\n";
echo "ATTENTION: Ce script va SUPPRIMER toutes les données !\n";
echo "Seul l'utilisateur Admin sera conservé.\n\n";

// En mode web, demander confirmation
if (php_sapi_name() !== 'cli') {
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'OUI') {
        echo "<h1>Confirmation Requise</h1>";
        echo "<p style='color:red;font-weight:bold;'>ATTENTION: Cette action va SUPPRIMER TOUTES les données !</p>";
        echo "<p>Seul l'utilisateur Admin (login: admin) sera conservé.</p>";
        echo "<p><a href='?confirm=OUI' style='background:red;color:white;padding:10px 20px;text-decoration:none;display:inline-block;border-radius:5px;'>OUI, RÉINITIALISER LA BASE</a></p>";
        exit;
    }
}

try {
    $pdo = getDB();
    
    echo "Début de la réinitialisation...\n\n";
    
    // Désactiver les contraintes de clés étrangères temporairement
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // 1. Vider les tables de données (pas la structure)
    echo "1. Vidage des tables...\n";
    $pdo->exec("TRUNCATE TABLE details_remboursement");
    $pdo->exec("TRUNCATE TABLE remboursements");
    $pdo->exec("TRUNCATE TABLE details_vente");
    $pdo->exec("TRUNCATE TABLE ventes");
    $pdo->exec("TRUNCATE TABLE mouvements_stock");
    $pdo->exec("TRUNCATE TABLE produits");
    $pdo->exec("TRUNCATE TABLE clients");
    $pdo->exec("TRUNCATE TABLE logs_activites");
    $pdo->exec("DELETE FROM fournisseurs"); // DELETE pour garder l'AUTO_INCREMENT
    $pdo->exec("DELETE FROM categories_produits");
    $pdo->exec("DELETE FROM utilisateurs");
    
    // Si une table email_log existe
    try {
        $pdo->exec("TRUNCATE TABLE email_log");
    } catch (Exception $e) {
        // Table n'existe pas, on ignore
    }
    
    echo "   ✓ Tables vidées\n\n";
    
    // 2. Recréer l'utilisateur Admin (mot de passe: admin123)
    echo "2. Recréation de l'utilisateur Admin...\n";
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("
        INSERT INTO utilisateurs (nom, prenom, email, telephone, login, mot_de_passe, role, statut) 
        VALUES ('Administrateur', 'Système', 'admin@chu-mahajanga.mg', '0123456789', 'admin', '$adminPassword', 'admin', 'actif')
    ");
    echo "   ✓ Admin créé (Login: admin, Mot de passe: admin123)\n\n";
    
    // 3. Recréer les catégories de base
    echo "3. Recréation des catégories de base...\n";
    $categories = [
        ['Antibiotiques', 'Médicaments antibactériens'],
        ['Antalgiques', 'Médicaments contre la douleur'],
        ['Antipaludiques', 'Médicaments contre le paludisme'],
        ['Cardiovasculaires', 'Médicaments pour le cœur et la circulation'],
        ['Dermatologiques', 'Produits pour la peau'],
        ['Gastro-intestinaux', 'Médicaments pour l\'appareil digestif'],
        ['Respiratoires', 'Médicaments pour les voies respiratoires'],
        ['Vitamines et Suppléments', 'Compléments alimentaires'],
        ['Antiseptiques', 'Produits désinfectants'],
        ['Matériel médical', 'Équipements et matériels médicaux']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO categories_produits (nom, description) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }
    echo "   ✓ " . count($categories) . " catégories créées\n\n";
    
    // 4. Réinitialiser les AUTO_INCREMENT
    echo "4. Réinitialisation des compteurs...\n";
    $pdo->exec("ALTER TABLE ventes AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE details_vente AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE produits AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE clients AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE fournisseurs AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE remboursements AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE mouvements_stock AUTO_INCREMENT = 1");
    echo "   ✓ Compteurs réinitialisés\n\n";
    
    // Réactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "=== RÉINITIALISATION TERMINÉE ===\n\n";
    echo "✓ Base de données réinitialisée avec succès\n";
    echo "✓ Admin: login = admin, mot de passe = admin123\n";
    echo "✓ 10 catégories de produits créées\n";
    echo "✓ Toutes les autres données ont été supprimées\n\n";
    echo "Vous pouvez maintenant ajouter manuellement:\n";
    echo "- Fournisseurs\n";
    echo "- Produits\n";
    echo "- Utilisateurs pharmaciens\n\n";
    
    if (php_sapi_name() !== 'cli') {
        echo "<p style='background:green;color:white;padding:20px;border-radius:10px;'>";
        echo "<strong>✓ SUCCÈS</strong><br>Base de données réinitialisée !<br>";
        echo "<a href='auth/login.php' style='color:white;text-decoration:underline;'>Aller à la page de connexion</a>";
        echo "</p>";
    }
    
} catch (Exception $e) {
    echo "✗ ERREUR: " . $e->getMessage() . "\n";
    if (isset($pdo)) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}
?>
