<?php
/**
 * Profil Pharmacien
 * HOPITAL CHU PZAGA ANDROVA MAHAJANGA
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isPharmacien()) {
    redirect('../auth/login.php');
}

$pdo = getDB();
$userId = $_SESSION['user_id'];

// Récupérer les infos utilisateur AVANT le traitement du formulaire
try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        redirect('dashboard.php');
    }
    
    // Force la mise à jour de la session avec les données fraîches de la BDD
    $_SESSION['user_photo'] = $user['photo_profil'];
    $_SESSION['user_nom'] = $user['nom'];
    $_SESSION['user_prenom'] = $user['prenom'];
    $_SESSION['user_email'] = $user['email'];
    
} catch (Exception $e) {
    error_log($e->getMessage());
    redirect('dashboard.php');
}

// Traitement formulaire de mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 1. Traitement de la photo de profil (si présente)
        if (isset($_FILES['photo'])) {
            if ($_FILES['photo']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['photo']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $uploadDir = '../uploads/profiles/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $newFilename = 'user_' . $userId . '_' . time() . '.' . $ext;
                    $uploadPath = $uploadDir . $newFilename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadPath)) {
                        // Supprimer l'ancienne photo si elle existe
                        if (!empty($user['photo_profil']) && file_exists('../' . $user['photo_profil'])) {
                            unlink('../' . $user['photo_profil']);
                        }
                        
                        $stmt = $pdo->prepare("UPDATE utilisateurs SET photo_profil = ? WHERE id = ?");
                        $stmt->execute(['uploads/profiles/' . $newFilename, $userId]);
                        
                        // Mettre à jour la session pour l'affichage immédiat dans la sidebar
                        $_SESSION['user_photo'] = 'uploads/profiles/' . $newFilename;
                        
                        setFlash('success', 'Photo de profil mise à jour !');
                    } else {
                        setFlash('error', 'Erreur lors du téléchargement de la photo.');
                    }
                } else {
                    setFlash('error', 'Format de fichier non supporté (JPG, PNG, GIF uniquement).');
                }
            } else {
                setFlash('error', 'Erreur lors du transfert de la photo.');
            }
            // Redirection immédiate après tentative de photo pour éviter de traiter le reste
            redirect('profil.php');
        }
        
        // 2. Traitement des informations personnelles (si le formulaire principal est soumis)
        if (isset($_POST['nom']) && isset($_POST['prenom'])) {
            $stmt = $pdo->prepare("
                UPDATE utilisateurs 
                SET nom = ?, prenom = ?, email = ?, telephone = ?
                WHERE id = ?
            ");
            $stmt->execute([
                clean($_POST['nom']),
                clean($_POST['prenom']),
                clean($_POST['email']),
                clean($_POST['telephone']),
                $userId
            ]);
            
            // Mise à jour de la session
            $_SESSION['user_nom'] = clean($_POST['nom']);
            $_SESSION['user_prenom'] = clean($_POST['prenom']);
            $_SESSION['user_email'] = clean($_POST['email']);
            
            // Mise à jour mot de passe si fourni
            if (!empty($_POST['nouveau_mdp'])) {
                if ($_POST['nouveau_mdp'] === $_POST['confirm_mdp']) {
                    $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
                    $stmt->execute([hashPassword($_POST['nouveau_mdp']), $userId]);
                    setFlash('success', 'Profil et mot de passe mis à jour !');
                } else {
                    setFlash('error', 'Les mots de passe ne correspondent pas.');
                }
            } else {
                setFlash('success', 'Profil mis à jour avec succès !');
            }
            redirect('profil.php');
        }
        
    } catch (Exception $e) {
        setFlash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        error_log($e->getMessage());
        redirect('profil.php');
    }
}

// Statistiques personnelles simplifiées
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_ventes,
            COALESCE(SUM(montant_total), 0) as montant_total
        FROM ventes 
        WHERE pharmacien_id = ?
    ");
    $stmt->execute([$userId]);
    $stats = $stmt->fetch();
    
    // Ventes ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as ventes_mois, COALESCE(SUM(montant_total), 0) as montant_mois
        FROM ventes 
        WHERE pharmacien_id = ? 
        AND MONTH(date_vente) = MONTH(CURDATE())
        AND YEAR(date_vente) = YEAR(CURDATE())
    ");
    $stmt->execute([$userId]);
    $statsMois = $stmt->fetch();
    
} catch (Exception $e) {
    error_log($e->getMessage());
    redirect('dashboard.php');
}

$pageTitle = 'Mon Profil';
$currentPage = 'profil';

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
<a href="profil.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2">
    <i class="fas fa-user-circle w-5"></i>
    <span class="font-medium">Mon Profil</span>
</a>
<?php
$sidebarMenu = ob_get_clean();

ob_start();
?>

<style>
.profile-card {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    position: relative;
    overflow: hidden;
}

.profile-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 400px;
    height: 400px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.profile-card::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -10%;
    width: 300px;
    height: 300px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 50%;
}

.avatar-wrapper {
    position: relative;
    width: 120px;
    height: 120px;
}

.avatar-ring {
    position: absolute;
    inset: -4px;
    background: linear-gradient(45deg, #ffffff, rgba(255, 255, 255, 0.6));
    border-radius: 50%;
    padding: 4px;
    animation: pulse-ring 3s ease-in-out infinite;
}

@keyframes pulse-ring {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.8; }
}

.avatar-inner {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    overflow: hidden;
    background: white;
    position: relative;
    z-index: 1;
}

.stat-card {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.stat-card:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateY(-2px);
}

.form-section {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
}

.form-section:hover {
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.input-group {
    position: relative;
}

.input-field {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #f9fafb;
}

.input-field:focus {
    outline: none;
    border-color: #059669;
    background: white;
    box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.input-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
}

.input-icon {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
}

.section-header {
    background: linear-gradient(135deg, #f0fdf4 0%, #d1fae5 100%);
    padding: 16px 24px;
    border-radius: 12px;
    margin-bottom: 24px;
}

.save-btn {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    color: white;
    padding: 14px 32px;
    border-radius: 10px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.3);
}

.save-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(5, 150, 105, 0.4);
}

.badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
}

.info-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
    font-size: 14px;
}

.camera-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.6);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    cursor: pointer;
    z-index: 2;
}

.avatar-wrapper:hover .camera-overlay {
    opacity: 1;
}

.divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, #e5e7eb, transparent);
    margin: 32px 0;
}
</style>

<div class="max-w-5xl mx-auto">
    
    <!-- Carte de Profil Principale avec Design Moderne -->
    <div class="profile-card rounded-2xl shadow-xl overflow-hidden mb-8 relative">
        <div class="p-8 relative z-10">
            <div class="flex flex-col md:flex-row items-center md:items-start justify-between gap-6">
                <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
                    <!-- Photo de profil avec effet -->
                    <div class="avatar-wrapper">
                        <div class="avatar-ring"></div>
                        <div class="avatar-inner">
                            <?php if (!empty($user['photo_profil']) && file_exists('../' . $user['photo_profil'])): ?>
                                <img src="../<?php echo htmlspecialchars($user['photo_profil']); ?>" 
                                     alt="Photo de profil" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-green-100 to-emerald-100">
                                    <i class="fas fa-user text-pharmacy-600 text-5xl"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <!-- Formulaire séparé pour la photo -->
                        <form method="POST" enctype="multipart/form-data" id="photoForm" style="display: none;">
                            <input type="file" id="photoUpload" name="photo" accept="image/*" class="hidden" onchange="document.getElementById('photoForm').submit()">
                        </form>
                        <label for="photoUpload" id="cameraOverlay" class="camera-overlay" style="display: none;">
                            <i class="fas fa-camera text-white text-2xl"></i>
                        </label>
                    </div>
                    
                    <!-- Info utilisateur -->
                    <div class="text-center md:text-left text-white">
                        <h1 class="text-3xl md:text-4xl font-bold mb-2">
                            <?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?>
                        </h1>
                        <div class="badge mb-3">
                            <i class="fas fa-user-md mr-2"></i>
                            Pharmacien
                        </div>
                        <div class="info-row text-white/90">
                            <i class="fas fa-envelope w-5"></i>
                            <span><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <?php if (!empty($user['telephone'])): ?>
                        <div class="info-row text-white/90">
                            <i class="fas fa-phone w-5"></i>
                            <span><?php echo htmlspecialchars($user['telephone']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Statistiques avec design amélioré -->
                <div class="grid grid-cols-2 gap-4 min-w-[280px]">
                    <div class="stat-card rounded-xl p-5 text-center">
                        <div class="text-white/70 text-xs uppercase tracking-wider mb-2 font-semibold">
                            Total Ventes
                        </div>
                        <div class="text-white text-3xl font-bold">
                            <?php echo number_format($stats['total_ventes']); ?>
                        </div>
                        <div class="text-white/60 text-xs mt-1">
                            <i class="fas fa-shopping-cart mr-1"></i>transactions
                        </div>
                    </div>
                    <div class="stat-card rounded-xl p-5 text-center">
                        <div class="text-white/70 text-xs uppercase tracking-wider mb-2 font-semibold">
                            Ce Mois
                        </div>
                        <div class="text-white text-3xl font-bold">
                            <?php echo number_format($statsMois['ventes_mois']); ?>
                        </div>
                        <div class="text-white/60 text-xs mt-1">
                            <i class="fas fa-calendar-alt mr-1"></i>ventes
                        </div>
                    </div>
                    <div class="stat-card rounded-xl p-5 text-center col-span-2">
                        <div class="text-white/70 text-xs uppercase tracking-wider mb-2 font-semibold">
                            Chiffre d'Affaires Total
                        </div>
                        <div class="text-white text-2xl font-bold">
                            <?php echo number_format($stats['montant_total'], 0, ',', ' '); ?> Ar
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaire de Modification avec design moderne -->
    <div class="form-section p-8">
        <div class="section-header flex justify-between items-center">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-user-circle text-pharmacy-600 mr-3 text-xl"></i>
                    Mon Profil
                </h2>
                <p class="text-gray-600 text-sm mt-1">Vos informations personnelles</p>
            </div>
            <button type="button" id="editBtn" class="edit-btn" onclick="toggleEdit()">
                <i class="fas fa-edit mr-2"></i>
                Modifier
            </button>
        </div>
        
        <form method="POST" enctype="multipart/form-data" id="profileForm">
            
            <!-- Informations Personnelles -->
            <div class="mb-8">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center">
                    <i class="fas fa-user-circle text-pharmacy-600 mr-2"></i>
                    Informations Personnelles
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="input-group">
                        <label class="input-label">
                            <i class="fas fa-id-card mr-1 text-pharmacy-600"></i>
                            Nom *
                        </label>
                        <input type="text" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required class="input-field" disabled>
                    </div>
                    
                    <div class="input-group">
                        <label class="input-label">
                            <i class="fas fa-user mr-1 text-pharmacy-600"></i>
                            Prénom *
                        </label>
                        <input type="text" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required class="input-field" disabled>
                    </div>
                    
                    <div class="input-group">
                        <label class="input-label">
                            <i class="fas fa-envelope mr-1 text-pharmacy-600"></i>
                            Email *
                        </label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="input-field" disabled>
                        <i class="fas fa-at input-icon"></i>
                    </div>
                    
                    <div class="input-group">
                        <label class="input-label">
                            <i class="fas fa-phone mr-1 text-pharmacy-600"></i>
                            Téléphone
                        </label>
                        <input type="text" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>" class="input-field" placeholder="Ex: 032 12 345 67" disabled>
                        <i class="fas fa-mobile-alt input-icon"></i>
                    </div>
                </div>
            </div>
            
            <div class="divider"></div>
            
            <!-- Changement de Mot de Passe -->
            <div class="mb-8" id="passwordSection" style="display: none;">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center">
                    <i class="fas fa-lock text-pharmacy-600 mr-2"></i>
                    Sécurité
                </h3>
                <p class="text-sm text-gray-500 mb-4">
                    <i class="fas fa-info-circle mr-1"></i>
                    Laissez vide si vous ne souhaitez pas changer votre mot de passe
                </p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="input-group">
                        <label class="input-label">
                            <i class="fas fa-key mr-1 text-pharmacy-600"></i>
                            Nouveau Mot de Passe
                        </label>
                        <input type="password" name="nouveau_mdp" class="input-field" placeholder="••••••••" disabled>
                        <i class="fas fa-shield-alt input-icon"></i>
                    </div>
                    
                    <div class="input-group">
                        <label class="input-label">
                            <i class="fas fa-check-circle mr-1 text-pharmacy-600"></i>
                            Confirmer Mot de Passe
                        </label>
                        <input type="password" name="confirm_mdp" class="input-field" placeholder="••••••••" disabled>
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                </div>
            </div>
            
            <!-- Boutons d'action (cachés par défaut) -->
            <div id="actionButtons" class="flex justify-end items-center gap-4 pt-6 border-t border-gray-100" style="display: none;">
                <p class="text-sm text-gray-500 mr-auto">
                    <i class="fas fa-asterisk text-red-500 text-xs mr-1"></i>
                    Champs obligatoires
                </p>
                <button type="button" onclick="cancelEdit()" class="cancel-btn">
                    <i class="fas fa-times mr-2"></i>
                    Annuler
                </button>
                <button type="submit" class="save-btn">
                    <i class="fas fa-save mr-2"></i>
                    Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let isEditing = false;

function toggleEdit() {
    isEditing = !isEditing;
    const inputs = document.querySelectorAll('#profileForm input:not([type="file"])');
    const editBtn = document.getElementById('editBtn');
    const actionButtons = document.getElementById('actionButtons');
    const passwordSection = document.getElementById('passwordSection');
    const cameraOverlay = document.getElementById('cameraOverlay');
    
    if (isEditing) {
        // Mode édition
        inputs.forEach(input => input.disabled = false);
        editBtn.style.display = 'none';
        actionButtons.style.display = 'flex';
        passwordSection.style.display = 'block';
        cameraOverlay.style.display = 'flex';
    } else {
        // Mode lecture
        inputs.forEach(input => input.disabled = true);
        editBtn.style.display = 'inline-flex';
        actionButtons.style.display = 'none';
        passwordSection.style.display = 'none';
        cameraOverlay.style.display = 'none';
    }
}

function cancelEdit() {
    // Annuler les modifications et recharger la page
    location.reload();
}
</script>

<style>
.edit-btn {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    color: white;
    padding: 10px 24px;
    border-radius: 10px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.3);
    display: inline-flex;
    align-items: center;
}

.edit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 12px -2px rgba(5, 150, 105, 0.4);
}

.cancel-btn {
    background: #6b7280;
    color: white;
    padding: 14px 32px;
    border-radius: 10px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.cancel-btn:hover {
    background: #4b5563;
    transform: translateY(-1px);
}

.input-field:disabled {
    background: #f3f4f6;
    cursor: not-allowed;
    opacity: 0.7;
}
</style>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
