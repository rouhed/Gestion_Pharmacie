<?php
// Simple copy for pharmacien (view-only, same as admin but with different sidebar)
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isPharmacien()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

// Récupérer tous les fournisseurs
try {
    $search = clean($_GET['search'] ?? '');
    $statut = clean($_GET['statut'] ?? '');
    
    $sql = "SELECT * FROM fournisseurs WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (nom_entreprise LIKE ? OR responsable LIKE ? OR ville LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if ($statut) {
        $sql .= " AND statut = ?";
        $params[] = $statut;
    }
    
    $sql .= " ORDER BY nom_entreprise ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $fournisseurs = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log($e->getMessage());
    $fournisseurs = [];
}

$pageTitle = 'Mes Fournisseurs';
$pageSubtitle = 'Liste des fournisseurs';
$currentPage = 'fournisseurs';

ob_start();
?>
<a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-home w-5"></i>
    <span class="font-medium">Tableau de bord</span>
</a>
<a href="fournisseurs.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2">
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

ob_start();
?>

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div class="flex-1 max-w-md">
        <form method="GET" class="relative">
            <input 
                type="text" 
                name="search" 
                value="<?php echo htmlspecialchars($search); ?>"
                placeholder="Rechercher un fournisseur..." 
                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 focus:border-pharmacy-500 outline-none"
            >
            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
        </form>
    </div>
    <div class="flex gap-2">
        <select name="statut" onchange="window.location.href='?statut=' + this.value + '&search=<?php echo urlencode($search); ?>'" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
            <option value="">Tous les statuts</option>
            <option value="actif" <?php echo $statut === 'actif' ? 'selected' : ''; ?>>Actifs</option>
            <option value="inactif" <?php echo $statut === 'inactif' ? 'selected' : ''; ?>>Inactifs</option>
        </select>
    </div>
</div>

<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <?php if (empty($fournisseurs)): ?>
        <div class="text-center py-16">
            <i class="fas fa-truck text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">Aucun fournisseur trouvé</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="gradient-pharmacy text-white">
                    <tr>
                        <th class="px-6 py-4 text-left font-semibold">Entreprise</th>
                        <th class="px-6 py-4 text-left font-semibold">Responsable</th>
                        <th class="px-6 py-4 text-left font-semibold">Contact</th>
                        <th class="px-6 py-4 text-left font-semibold">Ville</th>
                        <th class="px-6 py-4 text-center font-semibold">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($fournisseurs as $f): ?>
                        <tr class="hover:bg-gray-50 transition-all">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($f['nom_entreprise']); ?></div>
                                <?php if ($f['site_web']): ?>
                                    <a href="<?php echo htmlspecialchars($f['site_web']); ?>" target="_blank" class="text-xs text-pharmacy-600 hover:underline">
                                        <i class="fas fa-globe mr-1"></i><?php echo htmlspecialchars($f['site_web']); ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?php echo htmlspecialchars($f['responsable'] ?: '-'); ?></td>
                            <td class="px-6 py-4">
                                <?php if ($f['telephone']): ?>
                                    <div class="text-sm text-gray-600"><i class="fas fa-phone mr-1"></i><?php echo htmlspecialchars($f['telephone']); ?></div>
                                <?php endif; ?>
                                <?php if ($f['email']): ?>
                                    <div class="text-sm text-gray-600"><i class="fas fa-envelope mr-1"></i><?php echo htmlspecialchars($f['email']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?php echo htmlspecialchars($f['ville'] ?: '-'); ?></td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $f['statut'] === 'actif' ? 'bg-pharmacy-100 text-pharmacy-700' : 'bg-gray-200 text-gray-700'; ?>">
                                    <?php echo ucfirst($f['statut']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
