<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        body {
            overflow: hidden;
            height: 100vh;
        }
        
        .gradient-bg {
            background-color: #064e3b;
            background-image: radial-gradient(at 0% 0%, hsla(153,96%,39%,1) 0, transparent 50%), 
                              radial-gradient(at 50% 0%, hsla(142,76%,36%,1) 0, transparent 50%), 
                              radial-gradient(at 100% 0%, hsla(153,96%,39%,1) 0, transparent 50%);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(22, 163, 74, 0.1);
        }
        
        .logo-glow {
            filter: drop-shadow(0 8px 25px rgba(22, 163, 74, 0.4));
        }
        
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }
    </style>
</head>
<body class="gradient-bg h-screen flex items-center justify-center p-3 font-sans">
    
    <!-- Decorative Elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-20 left-10 w-80 h-80 bg-white rounded-full mix-blend-overlay filter blur-3xl opacity-10 animate-float"></div>
        <div class="absolute top-40 right-10 w-80 h-80 bg-pharmacy-300 rounded-full mix-blend-overlay filter blur-3xl opacity-10 animate-float" style="animation-delay: 2s;"></div>
    </div>

    <!-- Login Container -->
    <div class="relative w-full max-w-md">
        <div class="glass-effect p-8 rounded-2xl shadow-2xl">
        
        <!-- Logo CHU -->
        <div class="text-center mb-4">
            <div class="inline-block mb-3 animate-float">
                <?php 
                $logoPath = '../assets/images/chu.PNG';
                if (file_exists('../assets/images/chu.PNG')): 
                ?>
                    <img src="<?php echo $logoPath; ?>" alt="CHU Logo" class="h-16 w-auto mx-auto logo-glow">
                <?php else: ?>
                    <svg class="w-16 h-16 text-white mx-auto logo-glow" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 9h-5v5h-2v-5H6v-2h5V6h2v4h5v2z"/>
                    </svg>
                </div>
            </div>
            <?php endif; ?>

            <!-- Flash Message -->
            <?php if (!empty($flash['message'])): ?>
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-600 text-xs font-semibold text-center animate-pulse">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-3.5">
                
                <!-- Login Input -->
                <div>
                    <label for="login" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Identifiant
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-pharmacy-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <input 
                            type="text" 
                            id="login" 
                            name="login" 
                            required
                            autofocus
                            class="block w-full pl-10 pr-3 py-2.5 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-pharmacy-500 focus:border-pharmacy-500 transition-all outline-none bg-white text-sm"
                            placeholder="Votre identifiant"
                            value="<?php echo htmlspecialchars($login ?? ''); ?>"
                        >
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <label for="mot_de_passe" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Mot de passe
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-pharmacy-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input 
                            type="password" 
                            id="mot_de_passe" 
                            name="mot_de_passe" 
                            required
                            class="block w-full pl-10 pr-3 py-2.5 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-pharmacy-500 focus:border-pharmacy-500 transition-all outline-none bg-white text-sm"
                            placeholder="Votre mot de passe"
                        >
                    </div>
                </div>

                <!-- Role Selection -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-2">
                        Se connecter en tant que
                    </label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="relative flex items-center justify-center cursor-pointer">
                            <input 
                                type="radio" 
                                name="role" 
                                value="admin" 
                                class="peer sr-only" 
                                <?php echo (!isset($_POST['role']) || $_POST['role'] === 'admin') ? 'checked' : ''; ?>
                            >
                            <div class="w-full px-3 py-2.5 border-2 border-gray-200 bg-white rounded-lg peer-checked:border-pharmacy-600 peer-checked:bg-pharmacy-600 peer-checked:text-white text-gray-700 font-bold text-center transition-all hover:border-pharmacy-400 hover:shadow-md text-sm">
                                <svg class="w-6 h-6 mx-auto mb-0.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/>
                                </svg>
                                Admin
                            </div>
                        </label>
                        
                        <label class="relative flex items-center justify-center cursor-pointer">
                            <input 
                                type="radio" 
                                name="role" 
                                value="pharmacien" 
                                class="peer sr-only"
                                <?php echo (isset($_POST['role']) && $_POST['role'] === 'pharmacien') ? 'checked' : ''; ?>
                            >
                            <div class="w-full px-3 py-2.5 border-2 border-gray-200 bg-white rounded-lg peer-checked:border-pharmacy-600 peer-checked:bg-pharmacy-600 peer-checked:text-white text-gray-700 font-bold text-center transition-all hover:border-pharmacy-400 hover:shadow-md text-sm">
                                <svg class="w-6 h-6 mx-auto mb-0.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 9h-5v5h-2v-5H6v-2h5V6h2v4h5v2z"/>
                                </svg>
                                Pharmacien
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Submit Button -->
                <button 
                    type="submit"
                    class="w-full bg-gradient-to-r from-pharmacy-600 to-pharmacy-700 hover:from-pharmacy-700 hover:to-pharmacy-800 text-white font-bold py-3 px-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 text-sm"
                >
                    <span class="flex items-center justify-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                        </svg>
                        Se connecter
                    </span>
                </button>
            </form>

            <!-- Footer Info -->
            <div class="mt-4 pt-4 border-t border-gray-200 text-center">
                <p class="text-xs text-gray-500 font-medium">
                    © <?php echo date('Y'); ?> CHU PZAGA ANDROVA
                </p>
                <p class="text-xs text-gray-400 font-medium mt-1">
                    Version <?php echo APP_VERSION; ?>
                </p>
            </div>
        </div>
    </div>
    </div>

</body>
</html>
