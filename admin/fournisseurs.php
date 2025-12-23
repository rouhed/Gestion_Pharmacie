<?php
/**
 * Gestion des Fournisseurs - Admin
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'ajouter') {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO fournisseurs (nom_entreprise, responsable, adresse, ville, code_postal, telephone, email, fax, site_web, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                clean($_POST['nom_entreprise']),
                clean($_POST['responsable']),
                clean($_POST['adresse']),
                clean($_POST['ville']),
                clean($_POST['code_postal']),
                clean($_POST['telephone']),
                clean($_POST['email']),
                clean($_POST['fax']),
                clean($_POST['site_web']),
                clean($_POST['description'])
            ]);
            
            logActivity($_SESSION['user_id'], 'ajout_fournisseur', 'fournisseurs', "Ajout: " . $_POST['nom_entreprise']);
            setFlash('success', 'Fournisseur ajouté avec succès !');
        } catch (Exception $e) {
            setFlash('error', 'Erreur lors de l\'ajout du fournisseur.');
            error_log($e->getMessage());
        }
        redirect('fournisseurs.php');
    }
    
    elseif ($action === 'modifier') {
        try {
            $stmt = $pdo->prepare("
                UPDATE fournisseurs 
                SET nom_entreprise = ?, responsable = ?, adresse = ?, ville = ?, code_postal = ?, 
                    telephone = ?, email = ?, fax = ?, site_web = ?, description = ?, statut = ?
                WHERE id = ?
            ");
            $stmt->execute([
                clean($_POST['nom_entreprise']),
                clean($_POST['responsable']),
                clean($_POST['adresse']),
                clean($_POST['ville']),
                clean($_POST['code_postal']),
                clean($_POST['telephone']),
                clean($_POST['email']),
                clean($_POST['fax']),
                clean($_POST['site_web']),
                clean($_POST['description']),
                clean($_POST['statut']),
                intval($_POST['id'])
            ]);
            
            logActivity($_SESSION['user_id'], 'modification_fournisseur', 'fournisseurs', "Modif ID: " . $_POST['id']);
            setFlash('success', 'Fournisseur modifié avec succès !');
        } catch (Exception $e) {
            setFlash('error', 'Erreur lors de la modification.');
            error_log($e->getMessage());
        }
        redirect('fournisseurs.php');
    }
    
    elseif ($action === 'supprimer') {
        try {
            $id = intval($_POST['id']);
            $stmt = $pdo->prepare("DELETE FROM fournisseurs WHERE id = ?");
            $stmt->execute([$id]);
            
            logActivity($_SESSION['user_id'], 'suppression_fournisseur', 'fournisseurs', "Suppression ID: $id");
            setFlash('success', 'Fournisseur supprimé avec succès !');
        } catch (Exception $e) {
            setFlash('error', 'Impossible de supprimer ce fournisseur (produits associés).');
            error_log($e->getMessage());
        }
        redirect('fournisseurs.php');
    }
}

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

// Variables pour le layout
$pageTitle = 'Mes Fournisseurs';
$pageSubtitle = 'Gestion des fournisseurs';
$currentPage = 'fournisseurs';

// Menu sidebar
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

<!-- Header Actions -->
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
        <button onclick="document.getElementById('modalAjouter').classList.remove('hidden')" class="px-6 py-2 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 transition-all font-semibold shadow-lg">
            <i class="fas fa-plus mr-2"></i>
            Nouveau Fournisseur
        </button>
    </div>
</div>

<!-- Tableau des fournisseurs -->
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <?php if (empty($fournisseurs)): ?>
        <div class="text-center py-16">
            <i class="fas fa-truck text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 mb-4">Aucun fournisseur trouvé</p>
            <button onclick="document.getElementById('modalAjouter').classList.remove('hidden')" class="px-6 py-2 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 transition-all">
                Ajouter un fournisseur
            </button>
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
                        <th class="px-6 py-4 text-center font-semibold">Actions</th>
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
                            <td class="px-6 py-4 text-center">
                                <button onclick='openEditModal(<?php echo json_encode($f); ?>)' class="text-blue-600 hover:text-blue-800 mr-3" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="if(confirmDelete('Supprimer ce fournisseur ?')) document.getElementById('deleteForm<?php echo $f['id']; ?>').submit()" class="text-red-600 hover:text-red-800" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <form id="deleteForm<?php echo $f['id']; ?>" method="POST" class="hidden">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?php echo $f['id']; ?>">
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 bg-gray-50 border-t">
            <p class="text-sm text-gray-600"><strong><?php echo count($fournisseurs); ?></strong> fournisseur(s) trouvé(s)</p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Ajouter -->
<div id="modalAjouter" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="gradient-pharmacy p-6 text-white">
            <h3 class="text-xl font-bold">Nouveau Fournisseur</h3>
        </div>
        <form method="POST" class="p-6">
            <input type="hidden" name="action" value="ajouter">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nom de l'entreprise *</label>
                    <input type="text" name="nom_entreprise" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Responsable</label>
                    <input type="text" name="responsable" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Téléphone</label>
                    <input type="text" name="telephone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                    <input type="email" name="email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Fax</label>
                    <input type="text" name="fax" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Adresse</label>
                    <input type="text" name="adresse" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Ville</label>
                    <input type="text" name="ville" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Code Postal</label>
                    <input type="text" name="code_postal" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Site Web</label>
                    <input type="url" name="site_web" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none"></textarea>
                </div>
            </div>
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="document.getElementById('modalAjouter').classList.add('hidden')" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all">
                    Annuler
                </button>
                <button type="submit" class="px-6 py-2 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 transition-all">
                    Ajouter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier -->
<div id="modalModifier" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="gradient-pharmacy p-6 text-white">
            <h3 class="text-xl font-bold">Modifier le Fournisseur</h3>
        </div>
        <form method="POST" class="p-6" id="formModifier">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="edit_id">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nom de l'entreprise *</label>
                    <input type="text" name="nom_entreprise" id="edit_nom_entreprise" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Responsable</label>
                    <input type="text" name="responsable" id="edit_responsable" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Téléphone</label>
                    <input type="text" name="telephone" id="edit_telephone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                    <input type="email" name="email" id="edit_email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Fax</label>
                    <input type="text" name="fax" id="edit_fax" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Adresse</label>
                    <input type="text" name="adresse" id="edit_adresse" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Ville</label>
                    <input type="text" name="ville" id="edit_ville" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Code Postal</label>
                    <input type="text" name="code_postal" id="edit_code_postal" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Site Web</label>
                    <input type="url" name="site_web" id="edit_site_web" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                    <textarea name="description" id="edit_description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Statut</label>
                    <select name="statut" id="edit_statut" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 outline-none">
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="document.getElementById('modalModifier').classList.add('hidden')" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all">
                    Annuler
                </button>
                <button type="submit" class="px-6 py-2 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 transition-all">
                    Modifier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nom_entreprise').value = data.nom_entreprise;
    document.getElementById('edit_responsable').value = data.responsable || '';
    document.getElementById('edit_adresse').value = data.adresse || '';
    document.getElementById('edit_ville').value = data.ville || '';
    document.getElementById('edit_code_postal').value = data.code_postal || '';
    document.getElementById('edit_telephone').value = data.telephone || '';
    document.getElementById('edit_email').value = data.email || '';
    document.getElementById('edit_fax').value = data.fax || '';
    document.getElementById('edit_site_web').value = data.site_web || '';
    document.getElementById('edit_description').value = data.description || '';
    document.getElementById('edit_statut').value = data.statut;
    document.getElementById('modalModifier').classList.remove('hidden');
}
</script>

<?php
$content = ob_get_clean();

// Afficher le layout
require_once '../includes/layout.php';
