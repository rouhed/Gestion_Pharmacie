<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérification de l'accès
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

// Dossier d'upload
$uploadDir = '../assets/uploads/users/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Traitement des formulaires
$error = null;
$success = null;

// Suppression d'un utilisateur
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $idToDelete = (int)$_GET['delete'];
    
    // Empêcher la suppression de son propre compte
    if ($idToDelete === (int)$_SESSION['user_id']) {
        setFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    } else {
        try {
            $pdo = getDB();
            // Récupérer l'ancienne photo pour la supprimer si elle existe
            $stmt = $pdo->prepare("SELECT photo FROM utilisateurs WHERE id = ?");
            $stmt->execute([$idToDelete]);
            $userToDelete = $stmt->fetch();
            
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
            if ($stmt->execute([$idToDelete])) {
                // Supprimer le fichier photo physique
                if ($userToDelete && !empty($userToDelete['photo']) && file_exists('../' . $userToDelete['photo'])) {
                    unlink('../' . $userToDelete['photo']);
                }
                
                setFlash('success', 'Utilisateur supprimé avec succès.');
                logActivity($_SESSION['user_id'], 'delete', 'utilisateurs', "Suppression de l'utilisateur ID: $idToDelete");
            } else {
                setFlash('error', "Erreur lors de la suppression.");
            }
        } catch (PDOException $e) {
            setFlash('error', "Erreur SGBD: " . $e->getMessage());
        }
    }
    // Garder les filtres actuels lors de la redirection
    $queryString = http_build_query(array_diff_key($_GET, ['delete' => '']));
    redirect('utilisateurs.php' . ($queryString ? '?' . $queryString : ''));
}

// Ajout ou Modification d'un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $nom = clean($_POST['nom']);
        $prenom = clean($_POST['prenom']);
        $email = clean($_POST['email']);
        $telephone = clean($_POST['telephone']);
        $login = clean($_POST['login']);
        $role = clean($_POST['role']);
        $role = clean($_POST['role']);
        $role = clean($_POST['role']);
        $statut = clean($_POST['statut']);
        
        // Granular Permissions
        $acces_remb_client = isset($_POST['acces_remb_client']) ? 1 : 0;
        $acces_remb_facture = isset($_POST['acces_remb_facture']) ? 1 : 0;
        $acces_remb_manuel = isset($_POST['acces_remb_manuel']) ? 1 : 0;
        
        $password = !empty($_POST['password']) ? $_POST['password'] : null;
        
        // Gestion de l'upload photo
        $photoPath = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($fileInfo, $_FILES['photo']['tmp_name']);
            finfo_close($fileInfo);
            
            if (in_array($mimeType, $allowedTypes)) {
                $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('user_' . $login . '_') . '.' . $extension;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $filename)) {
                    $photoPath = 'assets/uploads/users/' . $filename;
                } else {
                    $error = "Erreur lors de l'upload de la photo.";
                }
            } else {
                $error = "Type de fichier non supporté (JPG, PNG, GIF, WEBP uniquement).";
            }
        }
        
        if (!$error) {
            try {
                $pdo = getDB();
                
                if ($action === 'add') {
                    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE login = ? OR email = ?");
                    $stmt->execute([$login, $email]);
                    if ($stmt->rowCount() > 0) {
                        $error = "Ce login ou cet email est déjà utilisé.";
                    } else {
                        if (empty($password)) {
                            $error = "Le mot de passe est obligatoire pour un nouvel utilisateur.";
                        } else {
                            $hash = hashPassword($password);
                            $hash = hashPassword($password);
                            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, login, mot_de_passe, role, statut, photo, acces_remb_client, acces_remb_facture, acces_remb_manuel) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            if ($stmt->execute([$nom, $prenom, $email, $telephone, $login, $hash, $role, $statut, $photoPath, $acces_remb_client, $acces_remb_facture, $acces_remb_manuel])) {
                                setFlash('success', "Utilisateur créé avec succès.");
                                logActivity($_SESSION['user_id'], 'create', 'utilisateurs', "Création de l'utilisateur $login");
                                redirect('utilisateurs.php');
                            } else {
                                $error = "Erreur lors de la création de l'utilisateur.";
                            }
                        }
                    }
                } elseif ($action === 'edit' && isset($_POST['user_id'])) {
                    $id = (int)$_POST['user_id'];
                    
                    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE (login = ? OR email = ?) AND id != ?");
                    $stmt->execute([$login, $email, $id]);
                    if ($stmt->rowCount() > 0) {
                        $error = "Ce login ou cet email est déjà utilisé par un autre utilisateur.";
                    } else {
                        $sql = "UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, telephone = ?, login = ?, role = ?, statut = ?, acces_remb_client = ?, acces_remb_facture = ?, acces_remb_manuel = ?";
                        $params = [$nom, $prenom, $email, $telephone, $login, $role, $statut, $acces_remb_client, $acces_remb_facture, $acces_remb_manuel];
                        
                        // Si une nouvelle photo est uploadée -> maj + suppression ancienne
                        if ($photoPath) {
                            // Récupérer ancienne photo
                            $stmtOld = $pdo->prepare("SELECT photo FROM utilisateurs WHERE id = ?");
                            $stmtOld->execute([$id]);
                            $oldPhoto = $stmtOld->fetchColumn();
                            if ($oldPhoto && file_exists('../' . $oldPhoto)) {
                                unlink('../' . $oldPhoto);
                            }
                            
                            $sql .= ", photo = ?";
                            $params[] = $photoPath;
                        }

                        if (!empty($password)) {
                            $sql .= ", mot_de_passe = ?";
                            $params[] = hashPassword($password);
                        }
                        
                        $sql .= " WHERE id = ?";
                        $params[] = $id;
                        
                        $stmt = $pdo->prepare($sql);
                        if ($stmt->execute($params)) {
                            // Si l'utilisateur modifie son propre profil, mettre à jour la session
                            if ($id === (int)$_SESSION['user_id']) {
                                $_SESSION['user_nom'] = $nom;
                                $_SESSION['user_prenom'] = $prenom;
                                if ($photoPath) {
                                    $_SESSION['user_photo'] = $photoPath;
                                }
                            }
                            
                            setFlash('success', "Utilisateur mis à jour avec succès.");
                            logActivity($_SESSION['user_id'], 'update', 'utilisateurs', "Mise à jour de l'utilisateur $login");
                            redirect('utilisateurs.php');
                        } else {
                            $error = "Erreur lors de la mise à jour.";
                        }
                    }
                }
            } catch (PDOException $e) {
                $error = "Erreur base de données: " . $e->getMessage();
            }
        }
    }
}

// Paramètres de filtrage et recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterRole = isset($_GET['role']) ? $_GET['role'] : 'all';

// Construction de la requête SQL
$sql = "SELECT * FROM utilisateurs WHERE 1=1";
$params = [];

// Filtre Rôle
if ($filterRole !== 'all') {
    $sql .= " AND role = ?";
    $params[] = $filterRole;
}

// Recherche (Nom, Prénom, Login, Email, Téléphone)
if (!empty($search)) {
    $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR login LIKE ? OR email LIKE ? OR telephone LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$sql .= " ORDER BY date_creation DESC";

// Récupération de la liste
$utilisateurs = [];
try {
    $pdo = getDB();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Impossible de récupérer les utilisateurs.";
}

$pageTitle = 'Paramètre Utilisateurs';
$pageSubtitle = 'Gestion des comptes (Admin & Pharmaciens)';
$currentPage = 'utilisateurs';

ob_start();
?>

<?php 
$flash = getFlash();
if ($flash): ?>
    <div class="mb-6 p-4 rounded-lg flex items-center justify-between <?php echo $flash['type'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <div class="flex items-center">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3 text-xl"></i>
            <span class="font-medium"><?php echo $flash['message']; ?></span>
        </div>
        <button onclick="this.parentElement.remove();" class="text-sm opacity-75 hover:opacity-100">&times;</button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="mb-6 p-4 rounded-lg bg-red-100 text-red-700 flex items-center">
        <i class="fas fa-exclamation-triangle mr-3 text-xl"></i>
        <span class="font-medium"><?php echo $error; ?></span>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- COLONNE 1: Formulaire Ajout/Edition -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 sticky top-6">
            <div class="flex justify-between items-center mb-6 pb-4 border-b">
                <h3 class="text-xl font-bold text-gray-800" id="formTitle">Ajouter un utilisateur</h3>
                <button type="button" id="btnReset" onclick="resetForm()" class="hidden text-sm text-gray-500 hover:text-gray-700 bg-gray-100 px-3 py-1 rounded transition">
                    <i class="fas fa-times mr-1"></i> Annuler
                </button>
            </div>
            
            <form method="POST" action="" id="userForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="userId" value="">
                
                <!-- Zone Aperçu Photo -->
                <div class="mb-6 flex flex-col items-center justify-center">
                    <div class="relative group cursor-pointer w-24 h-24 mb-2">
                        <img id="previewPhoto" src="../assets/images/default-avatar.png" onerror="this.src='https://ui-avatars.com/api/?name=U&background=random'" class="w-24 h-24 rounded-full object-cover border-4 border-gray-100 shadow-sm" alt="Aperçu">
                        <div class="absolute inset-0 bg-black bg-opacity-40 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity" onclick="document.getElementById('photoInput').click()">
                            <i class="fas fa-camera text-white"></i>
                        </div>
                    </div>
                    <label class="text-xs text-blue-600 font-medium cursor-pointer hover:underline" for="photoInput">Changer la photo</label>
                    <input type="file" name="photo" id="photoInput" class="hidden" accept="image/*" onchange="previewImage(this)">
                </div>

                <div class="space-y-4">
                    <!-- Identité -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom *</label>
                        <input type="text" name="nom" id="nom" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prénom *</label>
                        <input type="text" name="prenom" id="prenom" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                        <input type="email" name="email" id="email" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                        <input type="text" name="telephone" id="telephone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                    </div>

                    <div class="border-t pt-4 mt-4"></div>

                    <!-- Paramètres Compte -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Login *</label>
                        <input type="text" name="login" id="login" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mot de Passe <span id="pwdHint" class="font-normal text-xs text-gray-500 text-red-500">*</span></label>
                        <input type="password" name="password" id="password" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition" placeholder="••••••••">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Rôle *</label>
                            <select name="role" id="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                                <option value="pharmacien">Pharmacien</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Statut *</label>
                            <select name="statut" id="statut" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 transition">
                                <option value="actif">Actif</option>
                                <option value="inactif">Inactif</option>
                                <option value="inactif">Inactif</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Permission Remboursement (Pour Pharmaciens uniquement) -->
                    <div id="permRemboursementDiv" class="bg-blue-50 p-4 rounded-lg border border-blue-100 hidden">
                        <h4 class="text-xs font-bold text-blue-700 uppercase tracking-widest mb-3 border-b border-blue-200 pb-1">Accès Remboursements</h4>
                        
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <div class="flex items-center h-5">
                                    <input type="checkbox" name="acces_remb_client" id="acces_remb_client" class="h-4 w-4 text-pharmacy-600 focus:ring-pharmacy-500 border-gray-300 rounded">
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="acces_remb_client" class="font-medium text-gray-700">Par Client</label>
                                    <p class="text-gray-500 text-xs">Recherche globale des achats d'un client.</p>
                                </div>
                            </div>

                            <div class="flex items-start">
                                <div class="flex items-center h-5">
                                    <input type="checkbox" name="acces_remb_facture" id="acces_remb_facture" class="h-4 w-4 text-pharmacy-600 focus:ring-pharmacy-500 border-gray-300 rounded">
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="acces_remb_facture" class="font-medium text-gray-700">Par Facture</label>
                                    <p class="text-gray-500 text-xs">Remboursement ciblé via numéro de facture.</p>
                                </div>
                            </div>

                            <div class="flex items-start">
                                <div class="flex items-center h-5">
                                    <input type="checkbox" name="acces_remb_manuel" id="acces_remb_manuel" class="h-4 w-4 text-pharmacy-600 focus:ring-pharmacy-500 border-gray-300 rounded">
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="acces_remb_manuel" class="font-medium text-gray-700">Manuel</label>
                                    <p class="text-gray-500 text-xs">Saisie libre des produits à rembourser.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8">
                    <button type="submit" id="btnSubmit" class="w-full px-6 py-3 bg-pharmacy-600 text-white rounded-lg hover:bg-pharmacy-700 shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5 font-medium flex justify-center items-center">
                        <i class="fas fa-plus-circle mr-2"></i> <span>Ajouter l'utilisateur</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- COLONNE 2: Liste des utilisateurs -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <!-- Header : Filtres et Recherche -->
            <div class="p-5 border-b border-gray-200 bg-gray-50">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                    <!-- Filtres -->
                    <div class="flex space-x-2">
                        <a href="?role=all" class="px-3 py-1.5 rounded-full text-sm font-medium transition <?php echo $filterRole === 'all' ? 'bg-pharmacy-600 text-white shadow-md' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'; ?>">
                            Tous
                        </a>
                        <a href="?role=admin" class="px-3 py-1.5 rounded-full text-sm font-medium transition <?php echo $filterRole === 'admin' ? 'bg-pharmacy-600 text-white shadow-md' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'; ?>">
                            Admin
                        </a>
                        <a href="?role=pharmacien" class="px-3 py-1.5 rounded-full text-sm font-medium transition <?php echo $filterRole === 'pharmacien' ? 'bg-pharmacy-600 text-white shadow-md' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'; ?>">
                            Pharmacien
                        </a>
                    </div>

                    <!-- Recherche -->
                    <form action="" method="GET" class="relative">
                        <!-- Garder le filtre courant -->
                        <input type="hidden" name="role" value="<?php echo htmlspecialchars($filterRole); ?>">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Rechercher..." class="pl-9 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-pharmacy-500 focus:border-pharmacy-500 text-sm w-full md:w-64 transition">
                        <i class="fas fa-search absolute left-3 top-2.5 text-gray-400"></i>
                        <?php if (!empty($search)): ?>
                            <a href="utilisateurs.php" class="absolute right-2 top-2 text-gray-400 hover:text-gray-600" title="Effacer"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider w-20">Photo</th>
                            <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Identité</th>
                            <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Contact</th>
                            <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Rôle/Statut</th>
                            <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($utilisateurs)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-search mb-4 text-4xl text-gray-200 block"></i>
                                <p class="text-lg font-medium text-gray-600">Aucun résultat trouvé</p>
                                <p class="text-sm">Essayez de modifier vos filtres ou votre recherche.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($utilisateurs as $user): ?>
                            <tr class="hover:bg-gray-50 transition-colors group <?php echo $user['statut'] === 'inactif' ? 'bg-gray-50 opacity-75' : ''; ?>">
                                <td class="px-6 py-4">
                                    <?php 
                                    // Priorité à photo_profil, sinon photo (legacy)
                                    $displayPhoto = !empty($user['photo_profil']) ? $user['photo_profil'] : $user['photo'];
                                    
                                    if (!empty($displayPhoto) && file_exists('../' . $displayPhoto)): 
                                    ?>
                                        <img src="../<?php echo htmlspecialchars($displayPhoto); ?>" alt="Photo" class="h-10 w-10 rounded-full object-cover border border-gray-200 shadow-sm">
                                    <?php else: ?>
                                        <div class="h-10 w-10 flex-shrink-0 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-600 font-bold uppercase text-sm border border-indigo-200">
                                            <?php echo substr($user['nom'], 0, 1) . substr($user['prenom'], 0, 1); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="ml-1">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></div>
                                        <div class="text-xs text-gray-500 mt-0.5">
                                            Login: <span class="font-mono bg-yellow-100 px-1.5 py-0.5 rounded text-yellow-800 font-medium"><?php echo htmlspecialchars($user['login']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900 truncate max-w-[150px]" title="<?php echo htmlspecialchars($user['email']); ?>">
                                        <i class="far fa-envelope text-gray-400 mr-2 w-4"></i><?php echo htmlspecialchars($user['email']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500 mt-1">
                                        <i class="fas fa-phone text-gray-400 mr-2 w-4"></i><?php echo htmlspecialchars($user['telephone'] ?: '-'); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col space-y-1">
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 w-fit">
                                                Admin
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 w-fit">
                                                Pharmacien
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['statut'] === 'actif'): ?>
                                            <span class="text-xs text-green-600 flex items-center"><span class="w-1.5 h-1.5 bg-green-500 rounded-full mr-1.5"></span>Actif</span>
                                        <?php else: ?>
                                            <span class="text-xs text-red-600 flex items-center"><span class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1.5"></span>Inactif</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <button onclick='editUser(<?php echo json_encode($user); ?>)' 
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-800 transition" title="Modifier">
                                        <i class="fas fa-pen text-xs"></i>
                                    </button>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?php echo $user['id']; ?>" 
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-800 transition" title="Supprimer">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- Total count footer -->
            <div class="px-6 py-3 border-t border-gray-200 bg-gray-50 text-xs text-gray-500 flex justify-between">
                <span>Affichage de <?php echo count($utilisateurs); ?> utilisateur(s)</span>
                <?php if (!empty($search) || $filterRole !== 'all'): ?>
                    <a href="utilisateurs.php" class="text-blue-600 hover:underline">Réinitialiser tous les filtres</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function editUser(data) {
    // Mode Edition
    document.getElementById('formTitle').textContent = 'Modifier : ' + data.login;
    document.getElementById('formAction').value = 'edit';
    document.getElementById('userId').value = data.id;
    
    // Remplir les champs
    document.getElementById('nom').value = data.nom;
    document.getElementById('prenom').value = data.prenom;
    document.getElementById('email').value = data.email;
    document.getElementById('telephone').value = data.telephone;
    document.getElementById('login').value = data.login;
    document.getElementById('role').value = data.role;
    document.getElementById('role').value = data.role;
    document.getElementById('statut').value = data.statut;
    
    // Checkboxes
    document.getElementById('acces_remb_client').checked = (data.acces_remb_client == 1);
    document.getElementById('acces_remb_facture').checked = (data.acces_remb_facture == 1);
    document.getElementById('acces_remb_manuel').checked = (data.acces_remb_manuel == 1);
    
    togglePermissions(); // Update visibility based on role
    
    // Preview Photo
    const preview = document.getElementById('previewPhoto');
    if (data.photo && data.photo !== '') {
        preview.src = '../' + data.photo;
    } else {
        // Fallback si pas de photo
        preview.src = `https://ui-avatars.com/api/?name=${data.prenom}+${data.nom}&background=random`;
    }
    
    // Ajuster interface mot de passe
    const pwdInput = document.getElementById('password');
    const pwdHint = document.getElementById('pwdHint');
    const btnSubmit = document.getElementById('btnSubmit');
    
    pwdInput.removeAttribute('required');
    pwdHint.textContent = '(Vide pour garder)';
    pwdHint.className = 'font-normal text-xs text-gray-500';
    
    // Update Button
    btnSubmit.innerHTML = '<i class="fas fa-save mr-2"></i> <span>Enregistrer les modifications</span>';
    btnSubmit.classList.remove('bg-pharmacy-600', 'hover:bg-pharmacy-700');
    btnSubmit.classList.add('bg-blue-600', 'hover:bg-blue-700');
    
    // Show Reset Button
    document.getElementById('btnReset').classList.remove('hidden');
    
    // Scroll to form (useful on mobile)
    document.getElementById('formTitle').scrollIntoView({behavior: 'smooth'});
}

function resetForm() {
    // Reset Mode Creation
    document.getElementById('formTitle').textContent = 'Ajouter un utilisateur';
    document.getElementById('formAction').value = 'add';
    document.getElementById('userId').value = '';
    
    // Vider les champs
    document.getElementById('userForm').reset();
    document.getElementById('role').value = 'pharmacien';
    document.getElementById('role').value = 'pharmacien';
    document.getElementById('statut').value = 'actif';
    
    document.getElementById('acces_remb_client').checked = false;
    document.getElementById('acces_remb_facture').checked = false;
    document.getElementById('acces_remb_manuel').checked = false;
    
    togglePermissions();
    
    // Reset Photo
    document.getElementById('previewPhoto').src = '../assets/images/default-avatar.png'; // Make sure this exists or use fallback in onError
    
    // Restaurer interface mot de passe
    const pwdInput = document.getElementById('password');
    const pwdHint = document.getElementById('pwdHint');
    const btnSubmit = document.getElementById('btnSubmit');
    
    pwdInput.setAttribute('required', 'required');
    pwdHint.textContent = '*';
    pwdHint.className = 'font-normal text-xs text-gray-500 text-red-500';
    
    // Update Button
    btnSubmit.innerHTML = '<i class="fas fa-plus-circle mr-2"></i> <span>Ajouter l\'utilisateur</span>';
    btnSubmit.classList.add('bg-pharmacy-600', 'hover:bg-pharmacy-700');
    btnSubmit.classList.remove('bg-blue-600', 'hover:bg-blue-700');
    
    // Hide Reset Button
    document.getElementById('btnReset').classList.add('hidden');
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewPhoto').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function togglePermissions() {
    const roleSelect = document.getElementById('role');
    const div = document.getElementById('permRemboursementDiv');
    
    if (roleSelect && div) {
        // Show permissions ONLY if Pharmacist is selected
        if (roleSelect.value === 'pharmacien') {
            div.classList.remove('hidden');
        } else {
            div.classList.add('hidden');
        }
    }
}

// Attach listener and init
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role');
    if (roleSelect) {
        roleSelect.addEventListener('change', togglePermissions);
        togglePermissions();
    }
});
</script>

<?php
$content = ob_get_clean();

// Sidebar links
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
<a href="utilisateurs.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 shadow-lg">
    <i class="fas fa-users-cog w-5"></i>
    <span class="font-medium">Paramètre Utilisateurs</span>
</a>
<?php
$sidebarMenu = ob_get_clean();

require_once '../includes/layout.php';
