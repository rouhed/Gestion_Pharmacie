<?php
/**
 * Dashboard Admin
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

// Récupérer les statistiques
try {
    // Total produits
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM produits");
    $totalProduits = $stmt->fetch()['total'];
    
    // Total fournisseurs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM fournisseurs WHERE statut = 'actif'");
    $totalFournisseurs = $stmt->fetch()['total'];
    
    // Total ventes du jour
    $stmt = $pdo->query("SELECT COUNT(*) as total, COALESCE(SUM(montant_total), 0) as montant FROM ventes WHERE DATE(date_vente) = CURDATE()");
    $ventesJour = $stmt->fetch();
    
    // Produits en alerte
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE quantite_stock <= seuil_alerte AND statut != 'rupture'");
    $produitsAlerte = $stmt->fetch()['total'];
    
    // Produits en rupture
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE statut = 'rupture'");
    $produitsRupture = $stmt->fetch()['total'];
    
    // Ventes récentes
    $stmt = $pdo->query("
        SELECT v.*, CONCAT(u.nom, ' ', u.prenom) as pharmacien,
               CONCAT(c.nom, ' ', COALESCE(c.prenom, '')) as client
        FROM ventes v
        LEFT JOIN utilisateurs u ON v.pharmacien_id = u.id
        LEFT JOIN clients c ON v.client_id = c.id
        ORDER BY v.date_vente DESC
        LIMIT 5
    ");
    $ventesRecentes = $stmt->fetchAll();
    
    // Produits en alerte de stock
    $stmt = $pdo->query("
        SELECT p.*, f.nom_entreprise as fournisseur
        FROM produits p
        LEFT JOIN fournisseurs f ON p.fournisseur_id = f.id
        WHERE p.quantite_stock <= p.seuil_alerte
        ORDER BY p.quantite_stock ASC
        LIMIT 5
    ");
    $stockAlerte = $stmt->fetchAll();

    // Produits périmés
    $stmt = $pdo->query("
        SELECT p.*, f.nom_entreprise as fournisseur
        FROM produits p
        LEFT JOIN fournisseurs f ON p.fournisseur_id = f.id
        WHERE p.date_expiration < CURDATE()
        ORDER BY p.date_expiration ASC
        LIMIT 5
    ");
    $stockPerime = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur dashboard: " . $e->getMessage());
    setFlash('error', 'Erreur lors du chargement des données.');
}

// Variables pour le layout
$pageTitle = 'Tableau de Bord';
$pageSubtitle = 'Vue d\'ensemble de la pharmacie';
$currentPage = 'dashboard';

// Menu sidebar
ob_start();
?>
<a href="dashboard.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2">
    <i class="fas fa-home w-5"></i>
    <span class="font-medium">Tableau de bord</span>
</a>
<a href="fournisseurs.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-truck w-5"></i>
    <span class="font-medium">Mes Fournisseurs</span>
</a>
<a href="stock.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-boxes w-5"></i>
    <span class="font-medium">Magasin de Stock</span>
</a>
<a href="ventes.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-shopping-cart w-5"></i>
    <span class="font-medium">Mon Vente</span>
</a>
<a href="historique_ventes.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-history w-5"></i>
    <span class="font-medium">Historique des Ventes</span>
</a>
<?php if (canAccessReimbursement()): ?>
<a href="<?php echo getReimbursementLink(); ?>" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-file-invoice-dollar w-5"></i>
    <span class="font-medium">Remboursement</span>
</a>
<?php endif; ?>
<a href="utilisateurs.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-users-cog w-5"></i>
    <span class="font-medium">Paramètre Utilisateurs</span>
</a>
<?php
$sidebarMenu = ob_get_clean();

// Contenu de la page
ob_start();
?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    
    <!-- Total Produits -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium mb-1">Total Produits</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalProduits); ?></p>
            </div>
            <div class="w-16 h-16 bg-pharmacy-100 rounded-full flex items-center justify-center">
                <i class="fas fa-pills text-pharmacy-600 text-2xl"></i>
            </div>
        </div>
    </div>
    
    <!-- Fournisseurs -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium mb-1">Fournisseurs Actifs</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalFournisseurs); ?></p>
            </div>
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-truck text-blue-600 text-2xl"></i>
            </div>
        </div>
    </div>
    
    <!-- Ventes du jour -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
                <p class="text-gray-500 text-sm font-medium mb-1">Ventes Aujourd'hui</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $ventesJour['total']; ?></p>
                <p class="text-sm text-pharmacy-600 font-semibold truncate"><?php echo formatMontant($ventesJour['montant']); ?></p>
            </div>
            <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center">
                <i class="fas fa-shopping-cart text-purple-600 text-2xl"></i>
            </div>
        </div>
    </div>
    
    <!-- Alertes Stock -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium mb-1">Alertes Stock</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($produitsAlerte + $produitsRupture); ?></p>
                <p class="text-sm text-red-600 font-semibold"><?php echo $produitsRupture; ?> en rupture</p>
            </div>
            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-orange-600 text-2xl"></i>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    
    <!-- Ventes Récentes -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200 gradient-pharmacy">
            <h3 class="text-lg font-bold text-white flex items-center">
                <i class="fas fa-history mr-2"></i>
                Ventes Récentes
            </h3>
        </div>
        <div class="p-6">
            <?php if (empty($ventesRecentes)): ?>
                <p class="text-gray-500 text-center py-8">Aucune vente enregistrée</p>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($ventesRecentes as $vente): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-all">
                            <div class="flex-1">
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($vente['numero_facture']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($vente['client'] ?: 'Client anonyme'); ?></p>
                                <p class="text-xs text-gray-500 flex items-center mt-1">
                                    <i class="fas fa-user mr-1"></i>
                                    <?php echo htmlspecialchars($vente['pharmacien']); ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-pharmacy-600"><?php echo formatMontant($vente['montant_total']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo formatDateTime($vente['date_vente']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-center">
                    <a href="historique_ventes.php" class="text-pharmacy-600 hover:text-pharmacy-700 font-semibold text-sm">
                        Voir toutes les ventes <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Alertes Stock -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200 bg-orange-500">
            <h3 class="text-lg font-bold text-white flex items-center">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Stock en Alerte
            </h3>
        </div>
        <div class="p-6">
            <?php if (empty($stockAlerte)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-check-circle text-4xl text-pharmacy-500 mb-2"></i><br>
                    Tout va bien !
                </p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($stockAlerte as $produit): ?>
                        <div class="p-3 bg-orange-50 border border-orange-200 rounded-lg">
                            <p class="font-semibold text-gray-800 text-sm truncate" title="<?php echo htmlspecialchars($produit['nom_produit']); ?>">
                                <?php echo htmlspecialchars($produit['nom_produit']); ?>
                            </p>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-xs px-2 py-1 rounded-full <?php echo $produit['statut'] === 'rupture' ? 'bg-red-200 text-red-800' : 'bg-orange-200 text-orange-800'; ?>">
                                    <?php echo $produit['statut'] === 'rupture' ? 'Rupture' : 'Stock faible'; ?>
                                </span>
                                <span class="text-sm font-bold text-gray-700">
                                    <?php echo $produit['quantite_stock']; ?> / <?php echo $produit['seuil_alerte']; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-center">
                    <a href="stock.php" class="text-orange-600 hover:text-orange-700 font-semibold text-sm">
                        Gérer le stock <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stock Périmé -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200 bg-red-600">
            <h3 class="text-lg font-bold text-white flex items-center">
                <i class="fas fa-times-circle mr-2"></i>
                Stock Périmé
            </h3>
        </div>
        <div class="p-6">
            <?php if (empty($stockPerime)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-check-circle text-4xl text-pharmacy-500 mb-2"></i><br>
                    Aucun produit périmé
                </p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($stockPerime as $produit): ?>
                        <div class="p-3 bg-red-50 border border-red-200 rounded-lg">
                            <p class="font-semibold text-gray-800 text-sm truncate" title="<?php echo htmlspecialchars($produit['nom_produit']); ?>">
                                <?php echo htmlspecialchars($produit['nom_produit']); ?>
                            </p>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-xs px-2 py-1 rounded-full bg-red-200 text-red-800">
                                    Expiré le <?php echo date('d/m/Y', strtotime($produit['date_expiration'])); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-center">
                    <a href="stock.php" class="text-red-600 hover:text-red-700 font-semibold text-sm">
                        Gérer le stock <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// Afficher le layout
require_once '../includes/layout.php';
