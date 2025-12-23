<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$pdo = getDB();

// --- TRAITEMENT CATEGORIES (AJOUT / SUPPRESSION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_email']) && $_POST['action_email'] === 'send') {
    $destinataire = clean($_POST['email_fournisseur']);
    $sujet = clean($_POST['sujet']);
    $message = clean($_POST['message']);
    $produit_id = intval($_POST['email_produit_id']);
    
    if (empty($destinataire)) {
        setFlash('error', "Le fournisseur n'a pas d'adresse email valide.");
    } else {
        // Envoi réel via PHP mail()
        $headers = "From: ryiadmouhamed@gmail.com" . "\r\n" .
                   "Reply-To: ryiadmouhamed@gmail.com" . "\r\n" .
                   "X-Mailer: PHP/" . phpversion();

        // Tenter l'envoi
        if (@mail($destinataire, $sujet, $message, $headers)) {
            // Logger l'envoi
            try {
                $stmt = $pdo->prepare("INSERT INTO stock_email_log (produit_id, fournisseur_email, subject, message) VALUES (?, ?, ?, ?)");
                $stmt->execute([$produit_id, $destinataire, $sujet, $message]);
            } catch (Exception $e) {
                error_log("Email log error: " . $e->getMessage());
            }
            
            setFlash('success', "Email envoyé avec succès à $destinataire.");
        } else {
            // Echec technique (souvent localhost sans SMTP)
            error_log("Mail fail: To: $destinataire");
            setFlash('warning', "Email généré, mais non envoyé (Votre serveur local XAMPP n'a pas de serveur SMTP configuré). Sur un vrai hébergement, cela fonctionnerait.");
        }
    }
    redirect('stock.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_category'])) {
    $action = $_POST['action_category'];
    
    if ($action === 'add') {
        $nom_cat = clean($_POST['nom_cat']);
        if (!empty($nom_cat)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories_produits (nom) VALUES (?)");
                $stmt->execute([$nom_cat]);
                setFlash('success', "Catégorie '$nom_cat' ajoutée.");
            } catch (PDOException $e) {
                setFlash('error', "Erreur (doublon possible) : " . $e->getMessage());
            }
        }
    } elseif ($action === 'delete') {
        $cat_id = (int)$_POST['cat_id'];
        try {
            // Vérifier si utilisée
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE categorie_id = ?");
            $stmtCheck->execute([$cat_id]);
            if ($stmtCheck->fetchColumn() > 0) {
                setFlash('error', "Impossible de supprimer : cette catégorie contient des produits.");
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories_produits WHERE id = ?");
                $stmt->execute([$cat_id]);
                setFlash('success', "Catégorie supprimée.");
            }
        } catch (PDOException $e) {
            setFlash('error', "Erreur : " . $e->getMessage());
        }
    }
    redirect('stock.php');
}

// --- TRAITEMENT DU FORMULAIRE PRODUIT (AJOUT / MODIFICATION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_product'])) {
    
    $action = $_POST['action_product'];
    $nom_produit = clean($_POST['nom_produit']);
    $code_produit = clean($_POST['code_produit']);
    $categorie_id = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
    $fournisseur_id = !empty($_POST['fournisseur_id']) ? (int)$_POST['fournisseur_id'] : null;
    $prix_achat = (float)$_POST['prix_achat'];
    $prix_vente = (float)$_POST['prix_vente'];
    $quantite_stock = (int)$_POST['quantite_stock'];
    $seuil_alerte = (int)$_POST['seuil_alerte'];
    $unite_mesure = clean($_POST['unite_mesure']);
    $date_expiration = !empty($_POST['date_expiration']) ? $_POST['date_expiration'] : null;
    $localisation = clean($_POST['localisation']);
    
    if (empty($nom_produit) || empty($code_produit)) {
        setFlash('error', 'Le nom et le code du produit sont obligatoires.');
    } else {
        try {
            if ($action === 'add') {
                $stmtCheck = $pdo->prepare("SELECT id FROM produits WHERE code_produit = ?");
                $stmtCheck->execute([$code_produit]);
                if ($stmtCheck->fetch()) {
                    setFlash('error', "Le code produit $code_produit existe déjà.");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO produits (code_produit, nom_produit, categorie_id, fournisseur_id, prix_achat, prix_vente, quantite_stock, seuil_alerte, unite_mesure, date_expiration, localisation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$code_produit, $nom_produit, $categorie_id, $fournisseur_id, $prix_achat, $prix_vente, $quantite_stock, $seuil_alerte, $unite_mesure, $date_expiration, $localisation]);
                    logActivity($_SESSION['user_id'], 'create', 'stock', "Ajout produit: $nom_produit ($code_produit)");
                    setFlash('success', 'Produit ajouté avec succès.');
                    redirect('stock.php');
                }
            } elseif ($action === 'edit' && !empty($_POST['produit_id'])) {
                $id = (int)$_POST['produit_id'];
                $stmtCheck = $pdo->prepare("SELECT id FROM produits WHERE code_produit = ? AND id != ?");
                $stmtCheck->execute([$code_produit, $id]);
                if ($stmtCheck->fetch()) {
                    setFlash('error', "Le code produit $code_produit est déjà utilisé.");
                } else {
                    $stmt = $pdo->prepare("UPDATE produits SET code_produit=?, nom_produit=?, categorie_id=?, fournisseur_id=?, prix_achat=?, prix_vente=?, quantite_stock=?, seuil_alerte=?, unite_mesure=?, date_expiration=?, localisation=? WHERE id=?");
                    $stmt->execute([$code_produit, $nom_produit, $categorie_id, $fournisseur_id, $prix_achat, $prix_vente, $quantite_stock, $seuil_alerte, $unite_mesure, $date_expiration, $localisation, $id]);
                    logActivity($_SESSION['user_id'], 'update', 'stock', "Modification produit: $nom_produit ($id)");
                    setFlash('success', 'Produit modifié avec succès.');
                    redirect('stock.php');
                }
            }
        } catch (PDOException $e) {
            setFlash('error', "Erreur SQL : " . $e->getMessage());
        }
    }
}

// --- TRAITEMENT MOUVEMENT STOCK ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_mouvement']) && $_POST['action_mouvement'] === 'move') {
    $produit_id = (int)$_POST['mouv_produit_id'];
    $type = $_POST['type_mouvement']; 
    $quantite = (int)$_POST['quantite'];
    $motif = clean($_POST['motif']);
    
    if ($quantite <= 0) {
        setFlash('error', "La quantité doit être supérieure à 0.");
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT quantite_stock, prix_achat FROM produits WHERE id = ? FOR UPDATE");
            $stmt->execute([$produit_id]);
            $prod = $stmt->fetch();
            
            if (!$prod) throw new Exception("Produit introuvable.");
            
            $qte_avant = $prod['quantite_stock'];
            $qte_apres = $qte_avant;
            
            if ($type === 'entree') {
                $qte_apres += $quantite;
            } else {
                if ($qte_avant < $quantite) throw new Exception("Stock insuffisant.");
                $qte_apres -= $quantite;
            }
            
            $stmtUpd = $pdo->prepare("UPDATE produits SET quantite_stock = ? WHERE id = ?");
            $stmtUpd->execute([$qte_apres, $produit_id]);
            
            $stmtLog = $pdo->prepare("INSERT INTO mouvements_stock (produit_id, type_mouvement, quantite, quantite_avant, quantite_apres, prix_unitaire, motif, utilisateur_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtLog->execute([$produit_id, $type, $quantite, $qte_avant, $qte_apres, $prod['prix_achat'], $motif, $_SESSION['user_id']]);
            
            $pdo->commit();
            setFlash('success', "Mouvement enregistré.");
            redirect('stock.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('error', "Erreur : " . $e->getMessage());
        }
    }
}

// --- SUPPRESSION PRODUIT ---
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
        if ($stmt->execute([$_GET['delete']])) {
            setFlash('success', 'Produit supprimé.');
        } else {
            setFlash('error', 'Erreur suppression.');
        }
    } catch (PDOException $e) {
        setFlash('error', "Impossible de supprimer (lié à des données).");
    }
    redirect('stock.php');
}

// --- DONNEES ---
$search = $_GET['search'] ?? '';
$categorie_id = $_GET['categorie'] ?? 'all';
$statut_filter = $_GET['statut'] ?? 'all';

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
    $fournisseurs = $pdo->query("SELECT * FROM fournisseurs ORDER BY nom_entreprise")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Erreur SQL: " . $e->getMessage()); }

$pageTitle = 'Magasin de Stock';
$pageSubtitle = 'Gestion des produits médicaux';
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

ob_start();
?>

<!-- Header -->
<div class="flex flex-col xl:flex-row justify-between items-center mb-6 gap-4">
    <form class="flex flex-col md:flex-row gap-3 w-full xl:w-auto flex-1">
        <div class="relative w-full md:w-64">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Rechercher..." 
                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500 focus:border-pharmacy-500">
            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
        </div>
        
        <div class="flex items-center gap-2">
            <select name="categorie" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500">
                <option value="all">Toutes catégories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $categorie_id == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['nom']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="button" onclick="openCategoryModal()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg" title="Gérer les catégories">
                <i class="fas fa-cog"></i>
            </button>
        </div>
        
        <select name="statut" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pharmacy-500">
            <option value="all">Tous statuts</option>
            <option value="disponible" <?php echo $statut_filter === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
            <option value="alerte" <?php echo $statut_filter === 'alerte' ? 'selected' : ''; ?>>Stock Faible</option>
            <option value="rupture" <?php echo $statut_filter === 'rupture' ? 'selected' : ''; ?>>Rupture</option>
            <option value="a_expirer" <?php echo $statut_filter === 'a_expirer' ? 'selected' : ''; ?>>Bientôt Périmé</option>
            <option value="expire" <?php echo $statut_filter === 'expire' ? 'selected' : ''; ?>>Expiré</option>
        </select>
    </form>
            
    <button onclick="openModal('add')" class="bg-pharmacy-600 hover:bg-pharmacy-700 text-white px-5 py-2.5 rounded-lg flex items-center gap-2 shadow-lg transition whitespace-nowrap">
        <i class="fas fa-plus"></i>
        <span>Nouveau Produit</span>
    </button>
</div>

<!-- Liste -->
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
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase text-right">Actions</th>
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
                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                <?php if(in_array($prod['statut_calculé'], ['alerte', 'rupture', 'expire', 'a_expirer'])): ?>
                                    <button onclick='openEmailModal(<?php echo json_encode($prod); ?>)' 
                                            data-product-id="<?php echo $prod['id']; ?>"
                                            class="email-icon w-8 h-8 rounded-full bg-orange-50 text-orange-600 hover:bg-orange-100 transition" 
                                            title="Commander par Email">
                                        <i class="fas fa-envelope text-xs"></i>
                                    </button>
                                <?php endif; ?>
                                <button onclick='editProduct(<?php echo json_encode($prod); ?>)' class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-100 transition" title="Modifier">
                                    <i class="fas fa-edit text-xs"></i>
                                </button>
                                <a href="?delete=<?php echo $prod['id']; ?>" onclick="return confirmDelete()" class="inline-flex w-8 h-8 rounded-full bg-red-50 text-red-600 hover:bg-red-100 items-center justify-center transition" title="Supprimer">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="px-6 py-12 text-center text-gray-500">Aucun produit trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Catégories -->
<div id="categoryModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeCategoryModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            
            <!-- Header -->
            <div class="bg-gray-50 px-6 py-4 flex justify-between items-center border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-800 flex items-center">
                    <i class="fas fa-tags text-pharmacy-600 mr-2"></i> Gestion des Catégories
                </h3>
                <button onclick="closeCategoryModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="bg-white px-6 py-4">
                <!-- Form Ajout -->
                <form method="POST" action="" class="flex gap-2 mb-6">
                    <input type="hidden" name="action_category" value="add">
                    <div class="relative flex-1">
                        <input type="text" name="nom_cat" required placeholder="Nouvelle catégorie..." class="block w-full border-gray-300 rounded-lg shadow-sm focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm pl-4 pr-10 py-2.5">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <i class="fas fa-plus-circle text-gray-300"></i>
                        </div>
                    </div>
                    <button type="submit" class="bg-pharmacy-600 text-white px-4 py-2 rounded-lg hover:bg-pharmacy-700 shadow-md transition font-medium">Ajouter</button>
                </form>
                
                <!-- Liste Existantes -->
                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">Catégories Existantes</h4>
                <div class="max-h-60 overflow-y-auto border border-gray-100 rounded-lg">
                    <table class="min-w-full divide-y divide-gray-100">
                        <tbody class="divide-y divide-gray-50 bg-white">
                            <?php foreach ($categories as $cat): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3 text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($cat['nom']); ?></td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                            <input type="hidden" name="action_category" value="delete">
                                            <input type="hidden" name="cat_id" value="<?php echo $cat['id']; ?>">
                                            <button type="submit" class="text-red-400 hover:text-red-600 transition" title="Supprimer">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-3 sm:flex sm:flex-row-reverse">
                <button type="button" onclick="closeCategoryModal()" class="w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-100 sm:ml-3 sm:w-auto sm:text-sm transition">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Produit -->
<div id="productModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
            <!-- Header Modal -->
            <div class="bg-pharmacy-600 px-6 py-4 flex justify-between items-center">
                <div class="flex items-center text-white">
                    <div class="bg-white bg-opacity-20 rounded-lg p-2 mr-3">
                        <i class="fas fa-box-open text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold" id="modalTitle">Nouveau Produit</h3>
                </div>
                <button onclick="closeModal()" class="text-white hover:text-gray-200 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <!-- Formulaire -->
            <form method="POST" action="" id="productForm" class="p-4 bg-gray-50">
                <input type="hidden" name="action_product" id="formAction" value="add">
                <input type="hidden" name="produit_id" id="produitId">
                
                <div class="space-y-3">
                    <!-- Section 1: Informations Générales -->
                    <div class="bg-white p-3 rounded-lg shadow-sm border border-gray-100">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 border-b border-gray-100 pb-1">Informations Générales</h4>
                        
                        <!-- Ligne 1 : Nom (Full) -->
                        <div class="mb-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Nom du Médicament <span class="text-red-500">*</span></label>
                            <input type="text" name="nom_produit" id="nom_produit" required 
                                   class="block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 text-base py-2 px-3 transition ease-in-out duration-150" 
                                   placeholder="Ex: Paracétamol 500mg (Boîte de 10)">
                        </div>

                        <!-- Ligne 2 : Code, Cat, Fournisseur (3 cols) -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Code Produit <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none">
                                        <i class="fas fa-barcode text-gray-400"></i>
                                    </div>
                                    <input type="text" name="code_produit" id="code_produit" required 
                                           class="pl-8 block w-full bg-gray-50 border border-gateway-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                                <select name="categorie_id" id="categorie_id" class="block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition">
                                    <option value="">Sélectionner...</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nom']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                                <select name="fournisseur_id" id="fournisseur_id" class="block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition">
                                    <option value="">Sélectionner...</option>
                                    <?php foreach ($fournisseurs as $f): ?>
                                        <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['nom_entreprise']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Stock & Prix (Grid 2 cols) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <!-- Stock -->
                        <div class="bg-white p-3 rounded-lg shadow-sm border border-gray-100">
                            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 border-b border-gray-100 pb-1">Gestion du Stock</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock Initial</label>
                                    <input type="number" name="quantite_stock" id="quantite_stock" required min="0" class="block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition ease-in-out duration-150">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Unité</label>
                                    <input type="text" name="unite_mesure" id="unite_mesure" value="unité" class="block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition ease-in-out duration-150">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Seuil d'Alerte</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none">
                                            <i class="fas fa-bell text-orange-400"></i>
                                        </div>
                                        <input type="number" name="seuil_alerte" id="seuil_alerte" value="10" class="pl-8 block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition ease-in-out duration-150">
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Alerte si stock inférieur à cette valeur.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Prix -->
                        <div class="bg-white p-3 rounded-lg shadow-sm border border-gray-100">
                            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 border-b border-gray-100 pb-1">Tarification</h4>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Prix d'Achat</label>
                                    <div class="relative rounded-md shadow-sm">
                                        <input type="number" step="0.01" name="prix_achat" id="prix_achat" required class="block w-full pr-12 bg-gray-50 border border-gateway-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition ease-in-out duration-150">
                                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm">Ar</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-green-700 mb-1">Prix de Vente <span class="text-red-500">*</span></label>
                                    <div class="relative rounded-md shadow-sm">
                                        <input type="number" step="0.01" name="prix_vente" id="prix_vente" required 
                                               class="block w-full pr-12 bg-green-50 border-2 border-green-400 rounded-lg focus:ring-green-500 focus:border-green-500 text-lg font-bold text-green-700 py-2 transition ease-in-out duration-150">
                                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                            <span class="text-green-700 font-bold text-lg">Ar</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Détails (Expiration/Loc) -->
                    <div class="bg-white p-3 rounded-lg shadow-sm border border-gray-100">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 border-b border-gray-100 pb-1">Détails Supplémentaires</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date d'Expiration</label>
                                <input type="date" name="date_expiration" id="date_expiration" class="block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition ease-in-out duration-150">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Emplacement / Rayon</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none">
                                        <i class="fas fa-map-marker-alt text-gray-400"></i>
                                    </div>
                                    <input type="text" name="localisation" id="localisation" class="pl-8 block w-full bg-gray-50 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 sm:text-sm py-2 transition ease-in-out duration-150" placeholder="Ex: Rayon A, Étagère 2">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-end space-x-3 border-t border-gray-200 pt-4">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium shadow-sm transition">
                        Annuler
                    </button>
                    <button type="submit" class="px-5 py-2 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 font-medium shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5 flex items-center">
                        <i class="fas fa-save mr-2"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Email -->
<div id="emailModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeEmailModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            
            <div class="bg-gradient-to-r from-orange-500 to-red-500 px-6 py-4 flex justify-between items-center text-white">
                <h3 class="text-lg font-bold flex items-center">
                    <i class="fas fa-paper-plane mr-2"></i> Envoyer une Commande
                </h3>
                <button onclick="closeEmailModal()" class="text-white hover:text-gray-200 transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" action="" class="p-6 bg-gray-50">
                <input type="hidden" name="action_email" value="send">
                <input type="hidden" name="email_produit_id" id="emailProduitId">
                <input type="hidden" name="email_fournisseur" id="emailFournisseurAddr">

                <div class="space-y-4">
                    <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-gray-500 uppercase">Produit Concerné</span>
                            <span id="emailProdName" class="text-sm font-bold text-gray-800"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-500 uppercase">Destinataire</span>
                            <span id="emailFournisseur" class="text-sm font-bold text-blue-600"></span>
                        </div>
                        <p id="emailMissingWarning" class="hidden text-xs text-red-500 mt-2 font-bold bg-red-50 p-2 rounded">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Ce fournisseur n'a pas d'email enregistré.
                        </p>
                        <p id="emailHistoryWarning" class="hidden text-xs text-blue-600 mt-2 font-bold bg-blue-50 p-2 rounded">
                            <!-- Filled by JavaScript -->
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sujet</label>
                        <input type="text" name="sujet" id="emailSubject" required class="block w-full border-gray-300 rounded-md focus:ring-orange-500 focus:border-orange-500 sm:text-sm py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                        <textarea name="message" id="emailMessage" rows="6" required class="block w-full border-gray-300 rounded-md focus:ring-orange-500 focus:border-orange-500 sm:text-sm py-2"></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeEmailModal()" class="px-5 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium shadow-sm transition">
                        Annuler
                    </button>
                    <button type="submit" id="btnSendEmail" class="px-5 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 font-medium shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5 flex items-center">
                        <i class="fas fa-paper-plane mr-2"></i> Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openModal(mode, data = null) {
        document.getElementById('productModal').classList.remove('hidden');
        if (mode === 'edit' && data) {
            document.getElementById('modalTitle').textContent = 'Modifier Produit';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('produitId').value = data.id;
            document.getElementById('code_produit').value = data.code_produit;
            document.getElementById('nom_produit').value = data.nom_produit;
            document.getElementById('categorie_id').value = data.categorie_id || '';
            document.getElementById('fournisseur_id').value = data.fournisseur_id || '';
            document.getElementById('quantite_stock').value = data.quantite_stock;
            document.getElementById('unite_mesure').value = data.unite_mesure;
            document.getElementById('seuil_alerte').value = data.seuil_alerte;
            document.getElementById('prix_achat').value = data.prix_achat;
            document.getElementById('prix_vente').value = data.prix_vente;
            document.getElementById('date_expiration').value = data.date_expiration;
            document.getElementById('localisation').value = data.localisation;
        } else {
            document.getElementById('modalTitle').textContent = 'Nouveau Produit';
            document.getElementById('formAction').value = 'add';
            document.getElementById('produitId').value = '';
            document.getElementById('productForm').reset();
            document.getElementById('quantite_stock').value = 0; 
            document.getElementById('unite_mesure').value = 'unité';
        }
    }
    function closeModal() { document.getElementById('productModal').classList.add('hidden'); }
    function editProduct(data) { openModal('edit', data); }
    
    // --- EMAIL LOGIC ---
    // Pass PHP suppliers array to JS to lookup emails
    const suppliersData = <?php echo json_encode($fournisseurs); ?>;
    
    function openEmailModal(data) {
        document.getElementById('emailModal').classList.remove('hidden');
        document.getElementById('emailProduitId').value = data.id;
        document.getElementById('emailProdName').textContent = data.nom_produit;
        
        // Find supplier email
        const supplier = suppliersData.find(s => s.id == data.fournisseur_id);
        const email = (supplier && supplier.email) ? supplier.email : '';
        const name  = (supplier && supplier.nom_entreprise) ? supplier.nom_entreprise : 'Inconnu';
        
        document.getElementById('emailFournisseur').textContent = name + (email ? ` (${email})` : '');
        document.getElementById('emailFournisseurAddr').value = email;
        
        const btn = document.getElementById('btnSendEmail');
        const warn = document.getElementById('emailMissingWarning');
        
        if (!email) {
            warn.classList.remove('hidden');
        } else {
            warn.classList.add('hidden');
        }

        // Check if email was already sent recently
        fetch(`ajax/check_email_history.php?produit_id=${data.id}`)
            .then(r => r.json())
            .then(result => {
                const historyDiv = document.getElementById('emailHistoryWarning');
                if (result.found) {
                    const daysAgo = result.days_ago;
                    const dateStr = new Date(result.sent_at).toLocaleDateString('fr-FR');
                    historyDiv.innerHTML = `
                        <i class="fas fa-info-circle mr-1"></i> <strong>Déjà envoyé !</strong><br>
                        <span class="text-xs">Le ${dateStr} (il y a ${daysAgo} jour${daysAgo > 1 ? 's' : ''})</span>
                    `;
                    historyDiv.classList.remove('hidden');
                } else {
                    historyDiv.classList.add('hidden');
                }
            })
            .catch(err => console.error('Error checking email history:', err));

        // Pre-fill Subject and Message
        document.getElementById('emailSubject').value = `Commande Urgente : ${data.nom_produit}`;
        document.getElementById('emailMessage').value = `Bonjour ${name},\n\nNous souhaitons passer une commande pour le produit suivant qui est en rupture/faible stock :\n\nProduit : ${data.nom_produit}\nCode : ${data.code_produit}\n\nMerci de nous envoyer un devis.\n\nCordialement,\nService Pharmacie - CHU Pzaga Androva`;
    }
    
    function closeEmailModal() { document.getElementById('emailModal').classList.add('hidden'); }

    function openCategoryModal() { document.getElementById('categoryModal').classList.remove('hidden'); }
    function closeCategoryModal() { document.getElementById('categoryModal').classList.add('hidden'); }
    
    function confirmDelete() { return confirm("Voulez-vous vraiment supprimer ce produit ?"); }
    
    // --- LOAD EMAIL STATUS ON PAGE LOAD ---
    document.addEventListener('DOMContentLoaded', function() {
        fetch('ajax/get_email_status.php')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.product_ids) {
                    data.product_ids.forEach(productId => {
                        const icon = document.querySelector(`button.email-icon[data-product-id="${productId}"]`);
                        if (icon) {
                            // Change to green
                            icon.classList.remove('bg-orange-50', 'text-orange-600', 'hover:bg-orange-100');
                            icon.classList.add('bg-green-50', 'text-green-600', 'hover:bg-green-100');
                            icon.title = 'Email déjà envoyé - Cliquer pour voir';
                        }
                    });
                }
            })
            .catch(err => console.error('Error loading email status:', err));
    });
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
