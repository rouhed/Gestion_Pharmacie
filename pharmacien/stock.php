<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isPharmacien()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

// --- PARAMETRES DE FILTRAGE ---
$search = $_GET['search'] ?? '';
$categorie_id = $_GET['categorie'] ?? 'all';
$statut_filter = $_GET['statut'] ?? 'all';

// --- REQUETE PRODUITS ---
$sql = "SELECT * FROM vue_produits_detailles WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (nom_produit LIKE ? OR code_produit LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($categorie_id !== 'all') {
    $sql .= " AND categorie_id = ?";
    $params[] = $categorie_id;
}
if ($statut_filter !== 'all') {
    if ($statut_filter === 'rupture') $sql .= " AND statut_calculé = 'rupture'";
    elseif ($statut_filter === 'alerte') $sql .= " AND statut_calculé = 'alerte'";
    elseif ($statut_filter === 'expire') $sql .= " AND statut_calculé = 'expire'";
    elseif ($statut_filter === 'a_expirer') $sql .= " AND statut_calculé = 'a_expirer'";
    elseif ($statut_filter === 'disponible') $sql .= " AND statut_calculé = 'disponible'";
}

$sql .= " ORDER BY nom_produit ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $categories = $pdo->query("SELECT * FROM categories_produits ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    error_log("Error: " . $e->getMessage());
    $produits = [];
    $categories = [];
}

$pageTitle = 'Stock Médicaux';
$pageSubtitle = 'Consultation du stock';
$currentPage = 'stock';

ob_start();
?>
<a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-home w-5"></i>
    <span class="font-medium">Tableau de bord</span>
</a>
<a href="fournisseurs.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-truck w-5"></i>
    <span class="font-medium">Mes Fournisseurs</span>
</a>
<a href="stock.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2">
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

<!-- Header avec Filtres -->
<div class="flex flex-col xl:flex-row justify-between items-center mb-6 gap-4">
    <form class="flex flex-col md:flex-row gap-3 w-full xl:w-auto flex-1">
        <div class="relative w-full md:w-64">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Rechercher..." 
                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 focus:border-pharmacy-500">
            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
        </div>
        
        <select name="categorie" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500">
            <option value="all">Toutes catégories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $categorie_id == $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['nom']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        
        <select name="statut" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500">
            <option value="all">Tous statuts</option>
            <option value="disponible" <?php echo $statut_filter === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
            <option value="alerte" <?php echo $statut_filter === 'alerte' ? 'selected' : ''; ?>>Stock Faible</option>
            <option value="rupture" <?php echo $statut_filter === 'rupture' ? 'selected' : ''; ?>>Rupture</option>
            <option value="a_expirer" <?php echo $statut_filter === 'a_expirer' ? 'selected' : ''; ?>>Bientôt Périmé</option>
            <option value="expire" <?php echo $statut_filter === 'expire' ? 'selected' : ''; ?>>Expiré</option>
        </select>
    </form>
</div>

<!-- Tableau -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Produit</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Catégorie</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase text-center">Stock</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase text-right">Prix</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Expiration</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase text-center">Statut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (count($produits) > 0): ?>
                    <?php foreach ($produits as $prod): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900"><?php echo htmlspecialchars($prod['nom_produit']); ?></div>
                                <div class="text-xs text-gray-500 font-mono bg-gray-100 px-1 rounded mt-1 inline-block"><?php echo htmlspecialchars($prod['code_produit']); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($prod['nom_categorie'] ?? '-'); ?></td>
                            <td class="px-6 py-4 text-center">
                                <span class="font-bold text-lg <?php echo $prod['quantite_stock'] <= $prod['seuil_alerte'] ? 'text-red-500' : 'text-gray-800'; ?>">
                                    <?php echo $prod['quantite_stock']; ?>
                                </span>
                                <div class="text-xs text-gray-400"><?php echo htmlspecialchars($prod['unite_mesure']); ?></div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-medium"><?php echo formatMontant($prod['prix_vente']); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <?php if($prod['date_expiration']): 
                                    $dateExpi = $prod['date_expiration'];
                                    $dateDisplay = date('d/m/Y', strtotime($dateExpi));
                                    $st = $prod['statut_calculé'];
                                    $cls = ($st === 'expire') ? 'text-red-600 font-bold' : (($st === 'a_expirer') ? 'text-orange-600 font-medium' : 'text-gray-600');
                                ?>
                                    <div class="<?php echo $cls; ?>"><?php echo $dateDisplay; ?></div>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php
                                    $colors = [
                                        'disponible' => 'bg-green-100 text-green-700',
                                        'alerte' => 'bg-orange-100 text-orange-700',
                                        'rupture' => 'bg-red-100 text-red-700',
                                        'expire' => 'bg-gray-100 text-gray-700',
                                        'a_expirer' => 'bg-yellow-100 text-yellow-700'
                                    ];
                                    $labels = ['disponible'=>'En Stock', 'alerte'=>'Faible', 'rupture'=>'Rupture', 'expire'=>'Périmé', 'a_expirer'=>'Bientôt Périmé'];
                                    $st = $prod['statut_calculé'];
                                ?>
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $colors[$st] ?? 'bg-gray-100'; ?>">
                                    <?php echo $labels[$st] ?? $st; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="px-6 py-12 text-center text-gray-500">Aucun produit trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (count($produits) > 0): ?>
        <div class="px-6 py-4 bg-gray-50 border-t">
            <p class="text-sm text-gray-600"><strong><?php echo count($produits); ?></strong> produit(s) trouvé(s)</p>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
