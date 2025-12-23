<?php
/**
 * Historique des Ventes
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

// Filtres
$date_debut = $_GET['date_debut'] ?? date('Y-m-d'); // Par défaut aujourd'hui
$date_fin = $_GET['date_fin'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';
$pharmacien_id = $_GET['pharmacien'] ?? '';

// Récupérer la liste des utilisateurs (pharmaciens/admins) pour le filtre
try {
    $stmtUsers = $pdo->query("SELECT id, nom, prenom, role FROM utilisateurs ORDER BY nom ASC");
    $users = $stmtUsers->fetchAll();
} catch (Exception $e) {
    $users = [];
}



// Construction de la requête
$sql = "
    SELECT v.*, 
           CONCAT(u.nom, ' ', u.prenom) as pharmacien,
           CONCAT(c.nom, ' ', COALESCE(c.prenom, '')) as client,
           COUNT(dv.id) as nombre_produits
    FROM ventes v
    LEFT JOIN utilisateurs u ON v.pharmacien_id = u.id
    LEFT JOIN clients c ON v.client_id = c.id
    LEFT JOIN details_vente dv ON v.id = dv.vente_id
    WHERE 1=1
";

$params = [];

if ($date_debut && $date_fin) {
    $sql .= " AND DATE(v.date_vente) BETWEEN :date_debut AND :date_fin";
    $params[':date_debut'] = $date_debut;
    $params[':date_fin'] = $date_fin;
}

if ($pharmacien_id) {
    $sql .= " AND v.pharmacien_id = :pharmacien_id";
    $params[':pharmacien_id'] = $pharmacien_id;
}

if ($search) {
    $sql .= " AND (v.numero_facture LIKE :search1 OR c.nom LIKE :search2 OR c.prenom LIKE :search3)";
    $params[':search1'] = "%$search%";
    $params[':search2'] = "%$search%";
    $params[':search3'] = "%$search%";
}

$sql .= " GROUP BY v.id ORDER BY v.date_vente DESC";

// Totaux pour la période
$totalVentes = 0;
$mtTotal = 0;

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ventes = $stmt->fetchAll();
    
    foreach ($ventes as $v) {
        $totalVentes++;
        $mtTotal += $v['montant_total'];
    }
    
} catch (Exception $e) {
    error_log("Erreur historique ventes: " . $e->getMessage());
    setFlash('error', 'Erreur lors du chargement des données: ' . $e->getMessage());
    $ventes = [];
}

// Variables pour le layout
$pageTitle = 'Historique des Ventes';
$pageSubtitle = 'Gestion et consultation des ventes';
$currentPage = 'historique_ventes';

// Menu sidebar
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
<a href="stock.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-boxes w-5"></i>
    <span class="font-medium">Magasin de Stock</span>
</a>
<a href="ventes.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-shopping-cart w-5"></i>
    <span class="font-medium">Mon Vente</span>
</a>
<a href="historique_ventes.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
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

<!-- Filters Section -->
<div class="bg-white rounded-xl shadow-md p-6 mb-6">
    <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Date début</label>
            <input type="date" name="date_debut" value="<?php echo htmlspecialchars($date_debut); ?>" 
                   class="w-full rounded-lg border-gray-300 focus:border-pharmacy-500 focus:ring-pharmacy-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Date fin</label>
            <input type="date" name="date_fin" value="<?php echo htmlspecialchars($date_fin); ?>" 
                   class="w-full rounded-lg border-gray-300 focus:border-pharmacy-500 focus:ring-pharmacy-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Vendeur</label>
            <select name="pharmacien" class="w-full rounded-lg border-gray-300 focus:border-pharmacy-500 focus:ring-pharmacy-500">
                <option value="">Tous les vendeurs</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo $pharmacien_id == $user['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom'] . ' (' . ucfirst($user['role']) . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="N° Facture, Client..."
                   class="w-full rounded-lg border-gray-300 focus:border-pharmacy-500 focus:ring-pharmacy-500">
        </div>
        <div class="flex space-x-2">
            <button type="submit" class="flex-1 bg-pharmacy-600 text-white px-4 py-2 rounded-lg hover:bg-pharmacy-700 transition-colors flex items-center justify-center">
                <i class="fas fa-filter mr-2"></i> Filtrer
            </button>
            <a href="historique_ventes.php" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition-colors" title="Réinitialiser">
                <i class="fas fa-undo"></i>
            </a>
        </div>
    </form>
</div>

<!-- Stats Summary for Period -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-gradient-to-r from-pharmacy-600 to-pharmacy-500 rounded-xl p-6 text-white shadow-lg">
        <h3 class="text-pharmacy-100 text-sm font-medium mb-1">Total Ventes (Période)</h3>
        <p class="text-3xl font-bold"><?php echo formatMontant($mtTotal); ?></p>
    </div>
    <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
        <h3 class="text-gray-500 text-sm font-medium mb-1">Nombre de transactions</h3>
        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalVentes); ?></p>
    </div>
</div>

<!-- Sales Table -->
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
        <h3 class="text-lg font-bold text-gray-800">Liste des Ventes</h3>
        <span class="text-sm text-gray-500"><?php echo count($ventes); ?> résultat(s)</span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">N° Facture</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacien</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Articles</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($ventes)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                                <p>Aucune vente trouvée pour cette période</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ventes as $vente): ?>
                        <tr class="hover:bg-gray-50 transition-colors group">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDateTime($vente['date_vente']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-bold text-pharmacy-700 bg-pharmacy-50 px-2 py-1 rounded">
                                    <?php echo htmlspecialchars($vente['numero_facture']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($vente['client'] ?: 'Client anonyme'); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($vente['pharmacien']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    <?php echo $vente['nombre_produits']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-gray-900">
                                <?php echo formatMontant($vente['montant_total']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <button onclick="openInvoice('<?php echo $vente['id']; ?>')" 
                                        class="text-pharmacy-600 hover:text-pharmacy-900 bg-pharmacy-50 hover:bg-pharmacy-100 p-2 rounded-full transition-colors"
                                        title="Voir la facture">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function openInvoice(id) {
    const width = 900;
    const height = 800;
    const left = (screen.width - width) / 2;
    const top = (screen.height - height) / 2;
    
    window.open(
        `invoice_print.php?id=${id}&source=history`, 
        'Facture', 
        `width=${width},height=${height},top=${top},left=${left},popup=yes,toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes`
    );
}
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
