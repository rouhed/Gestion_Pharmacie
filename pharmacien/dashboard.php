<?php
/**
 * Dashboard Pharmacien
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !isPharmacien()) {
    redirect('../auth/login.php');
}

$pdo = getDB();
$userId = $_SESSION['user_id'];

// Récupérer les statistiques
try {
    // Total produits disponibles
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE statut != 'rupture'");
    $totalProduits = $stmt->fetch()['total'];
    
    // Total fournisseurs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM fournisseurs WHERE statut = 'actif'");
    $totalFournisseurs = $stmt->fetch()['total'];
    
    // Mes ventes du jour
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total, COALESCE(SUM(montant_total), 0) as montant 
        FROM ventes 
        WHERE DATE(date_vente) = CURDATE() AND pharmacien_id = ?
    ");
    $stmt->execute([$userId]);
    $mesVentesJour = $stmt->fetch();
    
    // Mes ventes du mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total, COALESCE(SUM(montant_total), 0) as montant 
        FROM ventes 
        WHERE MONTH(date_vente) = MONTH(CURDATE()) 
        AND YEAR(date_vente) = YEAR(CURDATE())
        AND pharmacien_id = ?
    ");
    $stmt->execute([$userId]);
    $mesVentesMois = $stmt->fetch();
    
    // Mes ventes récentes
    $stmt = $pdo->prepare("
        SELECT v.*, CONCAT(c.nom, ' ', COALESCE(c.prenom, '')) as client
        FROM ventes v
        LEFT JOIN clients c ON v.client_id = c.id
        WHERE v.pharmacien_id = ?
        ORDER BY v.date_vente DESC
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $mesVentes = $stmt->fetchAll();
    
    // Produits en alerte de stock
    $stmt = $pdo->query("
        SELECT p.*, f.nom_entreprise as fournisseur
        FROM produits p
        LEFT JOIN fournisseurs f ON p.fournisseur_id = f.id
        WHERE p.quantite_stock <= p.seuil_alerte
        ORDER BY p.quantite_stock ASC
        LIMIT 8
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
    error_log("Erreur dashboard pharmacien: " . $e->getMessage());
    setFlash('error', 'Erreur lors du chargement des données.');
}

// Variables pour le layout
$pageTitle = 'Tableau de Bord';
$pageSubtitle = 'Mon espace pharmacien';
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
    <span class="font-medium">Stock Médicaux</span>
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
<a href="profil.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-user-circle w-5"></i>
    <span class="font-medium">Mon Profil</span>
</a>
<?php
$sidebarMenu = ob_get_clean();

// Contenu de la page
ob_start();
?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    
    <!-- Produits Disponibles -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium mb-1">Produits Disponibles</p>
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
                <p class="text-gray-500 text-sm font-medium mb-1">Fournisseurs</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalFournisseurs); ?></p>
            </div>
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-truck text-blue-600 text-2xl"></i>
            </div>
        </div>
    </div>
    
    <!-- Mes Ventes Aujourd'hui -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
                <p class="text-gray-500 text-sm font-medium mb-1">Mes Ventes (Aujourd'hui)</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $mesVentesJour['total']; ?></p>
                <p class="text-sm text-pharmacy-600 font-semibold truncate"><?php echo formatMontant($mesVentesJour['montant']); ?></p>
            </div>
            <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center">
                <i class="fas fa-shopping-cart text-purple-600 text-2xl"></i>
            </div>
        </div>
    </div>
    
    <!-- Mes Ventes Mois -->
    <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex items-center justify-between">
            <div class="flex-1 min-w-0">
                <p class="text-gray-500 text-sm font-medium mb-1">Mes Ventes (Ce Mois)</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $mesVentesMois['total']; ?></p>
                <p class="text-sm text-pharmacy-600 font-semibold truncate"><?php echo formatMontant($mesVentesMois['montant']); ?></p>
            </div>
            <div class="w-16 h-16 bg-indigo-100 rounded-full flex items-center justify-center">
                <i class="fas fa-chart-line text-indigo-600 text-2xl"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <a href="ventes.php" class="block bg-gradient-to-r from-pharmacy-600 to-pharmacy-500 text-white rounded-xl p-6 shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-white bg-opacity-30 rounded-lg flex items-center justify-center">
                <i class="fas fa-plus text-2xl"></i>
            </div>
            <div>
                <p class="font-bold text-lg">Nouvelle Vente</p>
                <p class="text-pharmacy-100 text-sm">Enregistrer une vente</p>
            </div>
        </div>
    </a>
    
    <a href="stock.php" class="block bg-gradient-to-r from-blue-600 to-blue-500 text-white rounded-xl p-6 shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-white bg-opacity-30 rounded-lg flex items-center justify-center">
                <i class="fas fa-search text-2xl"></i>
            </div>
            <div>
                <p class="font-bold text-lg">Consulter Stock</p>
                <p class="text-blue-100 text-sm">Voir les produits</p>
            </div>
        </div>
    </a>
    
    <a href="fournisseurs.php" class="block bg-gradient-to-r from-purple-600 to-purple-500 text-white rounded-xl p-6 shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-white bg-opacity-30 rounded-lg flex items-center justify-center">
                <i class="fas fa-address-book text-2xl"></i>
            </div>
            <div>
                <p class="font-bold text-lg">Fournisseurs</p>
                <p class="text-purple-100 text-sm">Liste des fournisseurs</p>
            </div>
        </div>
    </a>
</div>

<!-- Reimbursement Actions (Conditional) -->
<?php if (canAccessReimbursement()): ?>
<h3 class="text-lg font-bold text-gray-700 mb-4 flex items-center">
    <i class="fas fa-file-invoice-dollar mr-2 text-red-500"></i> Gestion des Remboursements
</h3>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    
    <?php if (canAccessReimbursement('client')): ?>
    <a href="remboursements.php" class="block bg-white border-l-4 border-red-500 rounded-xl p-6 shadow-md hover:shadow-lg transform hover:-translate-y-1 transition-all group">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center group-hover:bg-red-200 transition">
                    <i class="fas fa-user-tag text-red-600 text-xl"></i>
                </div>
                <div>
                    <p class="font-bold text-gray-800">Par Client</p>
                    <p class="text-gray-500 text-xs">Historique & Remboursement</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-red-500 transition"></i>
        </div>
    </a>
    <?php endif; ?>

    <?php if (canAccessReimbursement('facture')): ?>
    <a href="remboursements_facture.php" class="block bg-white border-l-4 border-orange-500 rounded-xl p-6 shadow-md hover:shadow-lg transform hover:-translate-y-1 transition-all group">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center group-hover:bg-orange-200 transition">
                    <i class="fas fa-receipt text-orange-600 text-xl"></i>
                </div>
                <div>
                    <p class="font-bold text-gray-800">Par Facture</p>
                    <p class="text-gray-500 text-xs">Via Numéro de Facture</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-orange-500 transition"></i>
        </div>
    </a>
    <?php endif; ?>

    <?php if (canAccessReimbursement('manuel')): ?>
    <a href="remboursements_manuel.php" class="block bg-white border-l-4 border-pink-500 rounded-xl p-6 shadow-md hover:shadow-lg transform hover:-translate-y-1 transition-all group">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-pink-100 rounded-full flex items-center justify-center group-hover:bg-pink-200 transition">
                    <i class="fas fa-keyboard text-pink-600 text-xl"></i>
                </div>
                <div>
                    <p class="font-bold text-gray-800">Mode Manuel</p>
                    <p class="text-gray-500 text-xs">Saisie libre</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-pink-500 transition"></i>
        </div>
    </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Main Content Grid -->
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    
    <!-- Mes Ventes Récentes -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200 gradient-pharmacy">
            <h3 class="text-lg font-bold text-white flex items-center">
                <i class="fas fa-receipt mr-2"></i>
                Mes Ventes Récentes
            </h3>
        </div>
        <div class="p-6">
            <?php if (empty($mesVentes)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 mb-4">Aucune vente enregistrée</p>
                    <a href="ventes.php" class="inline-flex items-center px-4 py-2 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 transition-all">
                        <i class="fas fa-plus mr-2"></i>
                        Créer une vente
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">N° Facture</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Client</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach ($mesVentes as $vente): ?>
                                <tr class="hover:bg-gray-50 transition-all">
                                    <td class="px-4 py-3 font-semibold text-gray-800 text-sm">
                                        <?php echo htmlspecialchars($vente['numero_facture']); ?>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 text-sm">
                                        <?php echo htmlspecialchars($vente['client'] ?: 'Client anonyme'); ?>
                                    </td>
                                    <td class="px-4 py-3 text-gray-500 text-sm">
                                        <?php echo formatDateTime($vente['date_vente']); ?>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-pharmacy-600">
                                        <?php echo formatMontant($vente['montant_total']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 text-center">
                    <a href="historique_ventes.php" class="text-pharmacy-600 hover:text-pharmacy-700 font-semibold text-sm">
                        Voir toutes mes ventes <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Stock en Alerte -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200 bg-orange-500">
            <h3 class="text-lg font-bold text-white flex items-center">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Stock en Alerte
            </h3>
        </div>
        <div class="p-4 max-h-96 overflow-y-auto">
            <?php if (empty($stockAlerte)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-check-circle text-4xl text-pharmacy-500 mb-2"></i><br>
                    Stock OK
                </p>
            <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($stockAlerte as $produit): ?>
                        <div class="p-3 bg-orange-50 border border-orange-200 rounded-lg">
                            <p class="font-semibold text-gray-800 text-xs truncate" title="<?php echo htmlspecialchars($produit['nom_produit']); ?>">
                                <?php echo htmlspecialchars($produit['nom_produit']); ?>
                            </p>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-xs px-2 py-0.5 rounded-full <?php echo $produit['statut'] === 'rupture' ? 'bg-red-200 text-red-800' : 'bg-orange-200 text-orange-800'; ?>">
                                    <?php echo $produit['statut'] === 'rupture' ? 'Rupture' : 'Alerte'; ?>
                                </span>
                                <span class="text-xs font-bold text-gray-700">
                                    Qté: <?php echo $produit['quantite_stock']; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
        <div class="p-4 max-h-96 overflow-y-auto">
            <?php if (empty($stockPerime)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-check-circle text-4xl text-pharmacy-500 mb-2"></i><br>
                    Aucun produit périmé
                </p>
            <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($stockPerime as $produit): ?>
                        <div class="p-3 bg-red-50 border border-red-200 rounded-lg">
                            <p class="font-semibold text-gray-800 text-xs truncate" title="<?php echo htmlspecialchars($produit['nom_produit']); ?>">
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
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// Afficher le layout
require_once '../includes/layout.php';
