<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        pharmacy: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    },
                    fontFamily: {
                        'sans': ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        html {
            font-size: 80%;
        }
        .sidebar-active {
            background: linear-gradient(90deg, #16a34a 0%, #15803d 100%);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(22, 163, 74, 0.3);
        }
        
        .gradient-pharmacy {
            background: linear-gradient(135deg, #166534 0%, #15803d 50%, #16a34a 100%);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-slide-in {
            animation: slideIn 0.3s ease-out;
        }
    </style>
</head>
<body class="bg-gray-50 font-sans">
    
    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 w-64 gradient-pharmacy text-white shadow-2xl z-50">
        <div class="flex flex-col h-full">
            
            <!-- Logo -->
            <div class="flex items-center justify-center h-20 border-b border-pharmacy-600 px-4">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center">
                        <i class="fas fa-pills text-pharmacy-600 text-xl"></i>
                    </div>
                    <div>
                        <h1 class="font-bold text-lg leading-tight">CHU Pharmacie</h1>
                        <p class="text-pharmacy-200 text-xs"><?php echo APP_CITY; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-6 px-3">
                <?php echo $sidebarMenu ?? ''; ?>
            </nav>
            
            <!-- User Info & Logout -->
            <div class="border-t border-pharmacy-600 p-4">
                <div class="flex items-center space-x-3 mb-4">
                    <?php if (isset($_SESSION['user_photo']) && !empty($_SESSION['user_photo']) && file_exists(dirname(__DIR__) . '/' . $_SESSION['user_photo'])): ?>
                        <img src="<?php echo BASE_URL . '/' . htmlspecialchars($_SESSION['user_photo']); ?>" alt="Profile" class="w-10 h-10 rounded-full object-cover border-2 border-pharmacy-400">
                    <?php else: ?>
                        <div class="w-10 h-10 rounded-full bg-pharmacy-500 flex items-center justify-center border-2 border-pharmacy-400 text-white font-bold text-sm">
                            <?php echo strtoupper(substr($_SESSION['user_nom'] ?? '', 0, 1) . substr($_SESSION['user_prenom'] ?? '', 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold truncate"><?php echo ($_SESSION['user_nom'] ?? '') . ' ' . ($_SESSION['user_prenom'] ?? ''); ?></p>
                        <p class="text-xs text-pharmacy-200 truncate"><?php echo ucfirst($_SESSION['user_role'] ?? ''); ?></p>
                    </div>
                </div>
                <a href="<?php echo BASE_URL; ?>/auth/logout.php" class="flex items-center justify-center space-x-2 bg-pharmacy-600 hover:bg-pharmacy-700 rounded-lg py-2 px-4 transition-all">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="font-medium">Déconnexion</span>
                </a>
            </div>
        </div>
    </aside>
    
    <!-- Main Content -->
    <div class="ml-64 min-h-screen">
        
        <!-- Top Bar -->
        <header class="bg-white shadow-sm sticky top-0 z-40">
            <div class="flex items-center justify-between h-16 px-8">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo $pageTitle; ?></h2>
                    <?php if (isset($pageSubtitle)): ?>
                        <p class="text-sm text-gray-500"><?php echo $pageSubtitle; ?></p>
                    <?php endif; ?>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-right">
                        <p class="text-sm font-medium text-gray-700"><?php echo formatDate(time(), 'l d F Y'); ?></p>
                        <p class="text-xs text-gray-500" id="current-time"></p>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Page Content -->
        <main class="p-8">
            
            <!-- Flash Messages -->
            <?php 
            $flash = getFlash();
            if ($flash): 
                $alertClasses = [
                    'success' => 'bg-pharmacy-100 border-pharmacy-500 text-pharmacy-700',
                    'error' => 'bg-red-100 border-red-500 text-red-700',
                    'warning' => 'bg-yellow-100 border-yellow-500 text-yellow-700',
                    'info' => 'bg-blue-100 border-blue-500 text-blue-700',
                ];
                $iconClasses = [
                    'success' => 'fa-check-circle',
                    'error' => 'fa-exclamation-circle',
                    'warning' => 'fa-exclamation-triangle',
                    'info' => 'fa-info-circle',
                ];
            ?>
            <div class="mb-6 animate-slide-in">
                <div class="flex items-center p-4 border-l-4 rounded-lg <?php echo $alertClasses[$flash['type']] ?? $alertClasses['info']; ?>">
                    <i class="fas <?php echo $iconClasses[$flash['type']] ?? $iconClasses['info']; ?> text-xl mr-3"></i>
                    <p class="font-medium"><?php echo htmlspecialchars($flash['message']); ?></p>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Page Specific Content -->
            <?php echo $content ?? ''; ?>
            
        </main>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Update time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
        }
        updateTime();
        setInterval(updateTime, 1000);
        
        // Confirm delete
        function confirmDelete(message = 'Êtes-vous sûr de vouloir supprimer cet élément ?') {
            return confirm(message);
        }
    </script>
</body>
</html>
