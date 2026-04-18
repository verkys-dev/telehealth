<?php
session_start();

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fonction pour générer le menu de navigation selon l'état de connexion
function generateNavMenu() {
    if (isLoggedIn()) {
        return '
        <div class="hidden md:flex space-x-4">
            <a href="profile.php" class="px-6 py-2 text-teal-600 font-semibold hover:text-teal-700 transition-colors">
                Mon Profil
            </a>
            <a href="logout.php" class="px-6 py-2 bg-teal-600 text-white rounded-full font-semibold hover:bg-teal-700 transition-colors shadow-lg hover:shadow-xl transform hover:scale-105 duration-300">
                Déconnexion
            </a>
        </div>';
    } else {
        return '
        <div class="hidden md:flex space-x-4">
            <a href="login.php" class="px-6 py-2 text-teal-600 font-semibold hover:text-teal-700 transition-colors">
                Connexion
            </a>
            <a href="register.php" class="px-6 py-2 bg-teal-600 text-white rounded-full font-semibold hover:bg-teal-700 transition-colors shadow-lg hover:shadow-xl transform hover:scale-105 duration-300">
                S\'inscrire
            </a>
        </div>';
    }
}

// Fonction pour générer le menu mobile selon l'état de connexion
function generateMobileMenu() {
    if (isLoggedIn()) {
        return '
        <div class="pt-4 space-y-3">
            <a href="profile.php" class="block w-full text-center px-6 py-3 text-teal-600 font-semibold hover:text-teal-700 transition-colors border border-teal-600 rounded-full">
                Mon Profil
            </a>
            <a href="logout.php" class="block w-full text-center px-6 py-3 bg-teal-600 text-white rounded-full font-semibold hover:bg-teal-700 transition-colors shadow-lg">
                Déconnexion
            </a>
        </div>';
    } else {
        return '
        <div class="pt-4 space-y-3">
            <a href="login.php" class="block w-full text-center px-6 py-3 text-teal-600 font-semibold hover:text-teal-700 transition-colors border border-teal-600 rounded-full">
                Connexion
            </a>
            <a href="register.php" class="block w-full text-center px-6 py-3 bg-teal-600 text-white rounded-full font-semibold hover:bg-teal-700 transition-colors shadow-lg">
                S\'inscrire
            </a>
        </div>';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TéléSanté+ | Votre plateforme de télémédecine nouvelle génération</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.13.5/cdn.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
        .medical-gradient {
            background: linear-gradient(120deg, #48BB78, #38B2AC, #4299E1);
        }
        .card-hover {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(56, 178, 172, 0.15);
        }
        .medical-text {
            background: linear-gradient(120deg, #48BB78, #38B2AC);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
            100% { transform: translateY(0px); }
        }
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
        .slide-in {
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.6s ease-out;
        }
        .slide-in.active {
            opacity: 1;
            transform: translateY(0);
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        .timeline-dot::before {
            content: '';
            position: absolute;
            width: 2px;
            height: 100%;
            background-color: #38B2AC;
            left: 50%;
            transform: translateX(-50%);
            z-index: -1;
        }
    @keyframes fade-in {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    
    .animate-fade-in {
        animation: fade-in 0.8s ease-out forwards;
    }
    </style>
</head>
<body class="bg-gray-50">

<div id="loading-overlay" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-white transition-all duration-500">
    <div class="relative mb-6">
        <span class="text-5xl font-bold medical-text">TéléSanté+</span>
        <div class="absolute -bottom-3 left-0 w-full h-1 bg-gray-200 rounded-full overflow-hidden">
            <div id="progress-bar" class="h-full w-0 medical-gradient rounded-full transition-all duration-300"></div>
        </div>
    </div>
    
    <div class="relative h-20 w-20">
        <!-- Cercle tournant externe -->
        <div class="absolute inset-0 animate-spin">
            <svg class="w-full h-full" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="45" stroke="url(#medical-gradient)" stroke-width="8" fill="none" stroke-dasharray="60 200" stroke-linecap="round" />
                <defs>
                    <linearGradient id="medical-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#48BB78" />
                        <stop offset="50%" stop-color="#38B2AC" />
                        <stop offset="100%" stop-color="#4299E1" />
                    </linearGradient>
                </defs>
            </svg>
        </div>
        <!-- Icône médicale au milieu -->
        <div class="absolute inset-0 flex items-center justify-center text-teal-500 animate-pulse">
            <svg class="w-10 h-10" viewBox="0 0 24 24">
                <path fill="currentColor" d="M10.5 13H8v-3h2.5V7.5h3V10H16v3h-2.5v2.5h-3V13zM12 2L4 5v6c0 5.55 3.84 10.74 9 12c5.16-1.26 9-6.45 9-12V5l-8-3H12z"/>
            </svg>
        </div>
    </div>
    
    <div class="mt-6 text-gray-500 animate-pulse text-center max-w-xs px-4">
        <p>Préparation de votre expérience santé...</p>
    </div>
</div>

    <nav class="fixed w-full z-50 bg-white/90 backdrop-blur-lg shadow-sm" x-data="{ isOpen: false }">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center h-20">
                <div class="flex-shrink-0">
                    <span class="text-3xl font-bold medical-text">TéléSanté+</span>
                </div>
                
                <button @click="isOpen = !isOpen" class="md:hidden p-2 rounded-lg text-gray-500 hover:text-teal-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path x-show="!isOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"/>
                        <path x-show="isOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <div class="hidden md:flex space-x-8">
                    <a href="index.php" class="text-gray-700 hover:text-teal-600 font-medium transition-colors">Accueil</a>
                    <a href="about.html" class="text-gray-700 hover:text-teal-600 font-medium transition-colors">À Propos</a>
                    <a href="avis.html" class="text-gray-700 hover:text-teal-600 font-medium transition-colors">Témoignages</a>
                    <a href="contact.html" class="text-gray-700 hover:text-teal-600 font-medium transition-colors">Contact</a>
                </div>

                <?php echo generateNavMenu(); ?>
            </div>

            <!-- Menu mobile -->
            <div x-show="isOpen" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 transform -translate-y-4"
                 x-transition:enter-end="opacity-100 transform translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 transform translate-y-0"
                 x-transition:leave-end="opacity-0 transform -translate-y-4"
                 class="md:hidden bg-white rounded-lg shadow-xl mt-4 p-4">
                <div class="flex flex-col space-y-4">
                    <a href="index.php" class="text-gray-700 hover:text-teal-600 font-medium transition-colors py-2">Accueil</a>
                    <a href="about.html" class="text-gray-700 hover:text-teal-600 font-medium transition-colors py-2">À Propos</a>
                    <a href="avis.html" class="text-gray-700 hover:text-teal-600 font-medium transition-colors py-2">Témoignages</a>
                    <a href="contact.html" class="text-gray-700 hover:text-teal-600 font-medium transition-colors py-2">Contact</a>
                    <?php echo generateMobileMenu(); ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="medical-gradient min-h-screen flex items-center pt-20">
        <div class="max-w-7xl mx-auto px-4 py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                <div class="text-center md:text-left slide-in">
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-white mb-6 leading-tight">La santé connectée à portée de main</h1>
                    <p class="text-lg md:text-xl text-white/90 mb-8 leading-relaxed">Accédez à vos consultations médicales en quelques clics. Simple, rapide et sécurisé.</p>
                    <div class="space-y-4 md:space-y-0 md:space-x-4">
                        <a href="register.php" class="inline-block px-8 py-4 bg-white text-teal-600 rounded-full font-semibold hover:bg-gray-100 transition-all duration-300 transform hover:scale-105 shadow-lg">
                            Commencer maintenant
                        </a>
                        <a href="about.html" class="inline-block px-8 py-4 bg-teal-500/20 text-white rounded-full font-semibold hover:bg-teal-500/30 transition-all duration-300 backdrop-blur-sm">
                            En savoir plus
                        </a>
                    </div>
                </div>
                
                <div class="relative  md:block float-animation">
                    <img 
                        src="pic/pre.jpg" 
                        alt="Téléconsultation médicale" 
                        class="w-full h-auto rounded-2xl shadow-xl"
                    />
                </div>
            </div>
        </div>
    </div>

    <!-- Section Avantages -->
    <div class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-4xl font-bold text-center mb-16 medical-text">Une expérience santé révolutionnaire</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="card-hover bg-white p-8 rounded-2xl shadow-lg slide-in">
                    <svg class="w-16 h-16 text-teal-500 mb-6" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M13 2.05v3.03c3.39.49 6 3.39 6 6.92 0 .9-.18 1.75-.5 2.54l2.62 1.53c.56-1.24.88-2.62.88-4.07 0-5.18-3.95-9.45-9-9.95zM12 19c-3.87 0-7-3.13-7-7 0-3.53 2.61-6.43 6-6.92V2.05c-5.06.5-9 4.76-9 9.95 0 5.52 4.47 10 9.99 10 3.31 0 6.24-1.61 8.06-4.09l-2.6-1.53C16.17 17.98 14.21 19 12 19z"/>
                    </svg>
                    <h3 class="text-xl font-semibold mb-4">Ultra rapide</h3>
                    <p class="text-gray-600 leading-relaxed">Consultation en moins de 15 minutes, 24h/24 et 7j/7. Plus d'attente interminable.</p>
                </div>

                <div class="card-hover bg-white p-8 rounded-2xl shadow-lg slide-in" style="animation-delay: 0.2s;">
                    <svg class="w-16 h-16 text-teal-500 mb-6" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>
                    </svg>
                    <h3 class="text-xl font-semibold mb-4">100% sécurisé</h3>
                    <p class="text-gray-600 leading-relaxed">Vos données sont chiffrées et protégées selon les plus hauts standards de sécurité.</p>
                </div>

                <div class="card-hover bg-white p-8 rounded-2xl shadow-lg slide-in" style="animation-delay: 0.4s;">
                    <svg class="w-16 h-16 text-teal-500 mb-6" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M20 6h-4V4c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zM10 4h4v2h-4V4zm10 16H4V8h16v12z"/>
                        <path fill="currentColor" d="M13 10h-2v3H8v2h3v3h2v-3h3v-2h-3z"/>
                    </svg>
                    <h3 class="text-xl font-semibold mb-4">Suivi complet</h3>
                    <p class="text-gray-600 leading-relaxed">Ordonnances électroniques et suivi personnalisé de votre traitement.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Comment ça marche -->
    <div class="py-24 bg-gray-50 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-4xl font-bold text-center mb-16 medical-text">En 4 étapes simples</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 relative timeline-dot">
                <div class="relative slide-in" style="animation-delay: 0.1s;">
                    <div class="bg-white p-6 rounded-2xl shadow-lg mb-4">
                        <div class="w-12 h-12 medical-gradient rounded-full flex items-center justify-center text-white font-bold mb-4">1</div>
                        <h3 class="text-xl font-semibold mb-2">Inscription rapide</h3>
                        <p class="text-gray-600">Créez votre compte en moins de 2 minutes avec une interface simple et intuitive.</p>
                    </div>
                </div>

                <div class="relative slide-in" style="animation-delay: 0.2s;">
                    <div class="bg-white p-6 rounded-2xl shadow-lg mb-4">
                        <div class="w-12 h-12 medical-gradient rounded-full flex items-center justify-center text-white font-bold mb-4">2</div>
                        <h3 class="text-xl font-semibold mb-2">Choix du médecin</h3>
                        <p class="text-gray-600">Sélectionnez parmi nos experts certifiés selon vos besoins spécifiques.</p>
                    </div>
                </div>

                <div class="relative slide-in" style="animation-delay: 0.3s;">
                    <div class="bg-white p-6 rounded-2xl shadow-lg mb-4">
                        <div class="w-12 h-12 medical-gradient rounded-full flex items-center justify-center text-white font-bold mb-4">3</div>
                        <h3 class="text-xl font-semibold mb-2">Consultation HD</h3>
                        <p class="text-gray-600">Échange vidéo en haute définition avec votre médecin, comme en cabinet.</p>
                    </div>
                </div>

                <div class="relative slide-in" style="animation-delay: 0.4s;">
                    <div class="bg-white p-6 rounded-2xl shadow-lg mb-4">
                        <div class="w-12 h-12 medical-gradient rounded-full flex items-center justify-center text-white font-bold mb-4">4</div>
                        <h3 class="text-xl font-semibold mb-2">Suivi digital</h3>
                        <p class="text-gray-600">Recevez votre ordonnance électronique et bénéficiez d'un suivi personnalisé.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Témoignages -->
    <div class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-4xl font-bold text-center mb-16 medical-text">Ce qu'en disent nos patients</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="card-hover bg-white p-8 rounded-2xl shadow-lg slide-in">
                    <div class="flex items-center mb-6">
                        <div class="w-16 h-16 rounded-full bg-teal-100 flex items-center justify-center mr-4">
                            <svg class="w-8 h-8 text-teal-600" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold">Sophie L.</h4>
                            <div class="flex text-yellow-400">★★★★★</div>
                        </div>
                    </div>
                    <p class="text-gray-600 leading-relaxed italic">"Un service exceptionnel qui m'a permis d'avoir une consultation rapidement pour ma fille. Les médecins sont très professionnels."</p>
                </div>

                <div class="card-hover bg-white p-8 rounded-2xl shadow-lg slide-in" style="animation-delay: 0.2s;">
                    <div class="flex items-center mb-6">
                        <div class="w-16 h-16 rounded-full bg-teal-100 flex items-center justify-center mr-4">
                            <svg class="w-8 h-8 text-teal-600" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold">Marc D.</h4>
                            <div class="flex text-yellow-400">★★★★★</div>
                        </div>
                    </div>
                    <p class="text-gray-600 leading-relaxed italic">"Interface intuitive et médecins à l'écoute. Je recommande vivement pour tous les problèmes de santé du quotidien."</p>
                </div>

                <div class="card-hover bg-white p-8 rounded-2xl shadow-lg slide-in" style="animation-delay: 0.4s;">
                    <div class="flex items-center mb-6">
                        <div class="w-16 h-16 rounded-full bg-teal-100 flex items-center justify-center mr-4">
                            <svg class="w-8 h-8 text-teal-600" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold">Dr. Emma R.</h4>
                            <div class="flex text-yellow-400">★★★★★</div>
                        </div>
                    </div>
                    <p class="text-gray-600 leading-relaxed italic">"En tant que médecin utilisateur de la plateforme, je suis impressionnée par la qualité du service et la facilité d'utilisation."</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer moderne -->
    <footer class="medical-gradient text-white py-16">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12">
                <div class="slide-in">
                    <h3 class="text-2xl font-bold mb-6">TéléSanté+</h3>
                    <p class="text-white/80">Révolutionnons ensemble l'accès aux soins de santé.</p>
                </div>
                <div class="slide-in" style="animation-delay: 0.2s;">
                    <h3 class="text-xl font-semibold mb-6">Navigation</h3>
                    <ul class="space-y-3">
                        <li><a href="index.html" class="text-white/80 hover:text-white transition-colors">Accueil</a></li>
                        <li><a href="about.html" class="text-white/80 hover:text-white transition-colors">À Propos</a></li>
                        <li><a href="avis.html" class="text-white/80 hover:text-white transition-colors">Témoignages</a></li>
                        <li><a href="contact.html" class="text-white/80 hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>
                <div class="slide-in" style="animation-delay: 0.3s;">
                    <h3 class="text-xl font-semibold mb-6">Contact</h3>
                    <ul class="space-y-3">
                        <li class="flex items-center">
                            <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                            </svg>
                            contact@telesante.fr
                        </li>
                        <li class="flex items-center">
                            <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M6.62 10.79c1.44 2.83 3.76 5.15 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                            </svg>
                            01 23 45 67 89
                        </li>
                        <li class="flex items-center">
                            <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                            </svg>
                            Cotonou, Bénin
                        </li>
                    </ul>
                </div>
                <div class="slide-in" style="animation-delay: 0.4s;">
                    <h3 class="text-xl font-semibold mb-6">Légal</h3>
                    <ul class="space-y-3">
                        <li><a href="confidentialité.html" class="text-white/80 hover:text-white transition-colors">Mentions légales</a></li>
                        <li><a href="confidentialité.html" class="text-white/80 hover:text-white transition-colors">Politique de confidentialité</a></li>
                        <li><a href="confidentialité.html" class="text-white/80 hover:text-white transition-colors">CGU</a></li>
                        <li><a href="confidentialité.html" class="text-white/80 hover:text-white transition-colors">RGPD</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/20 mt-12 pt-8 text-center">
                <p class="text-white/60">© <?php echo date('Y'); ?> TéléSanté+. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const loadingOverlay = document.getElementById('loading-overlay');
        const progressBar = document.getElementById('progress-bar');
        const body = document.body;
        
        // Désactiver le défilement pendant le chargement
        body.style.overflow = 'hidden';
        
        // Animation de la barre de progression
        let progress = 0;
        const interval = setInterval(() => {
            progress += 1;
            progressBar.style.width = progress + '%';
            
            if (progress >= 100) {
                clearInterval(interval);
                
                // Faire disparaître l'overlay de chargement
                loadingOverlay.classList.add('opacity-0');
                setTimeout(() => {
                    loadingOverlay.style.display = 'none';
                    body.style.overflow = 'auto';
                    
                    // Animation d'entrée pour les éléments principaux
                    const heroSection = document.querySelector('.medical-gradient.min-h-screen');
                    heroSection.classList.add('animate-fade-in');
                }, 500); // Attendre que l'animation de fondu soit terminée
            }
        }, 30); // 3000ms / 100 = 30ms par étape pour atteindre 3 secondes
        
        // Simuler un chargement plus réaliste (ralentir au milieu, accélérer à la fin)
        setTimeout(() => {
            interval;
        }, 3000);
    });

        // Animation au scroll
        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };

        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                }
            });
        }, observerOptions);

        document.addEventListener('DOMContentLoaded', function() {
            // Initialisation des animations au scroll
            document.querySelectorAll('.slide-in').forEach(el => {
                observer.observe(el);
            });

            // Navigation sticky
            const nav = document.querySelector('nav');
            const handleScroll = () => {
                if (window.scrollY > 50) {
                    nav.classList.add('shadow-md');
                } else {
                    nav.classList.remove('shadow-md');
                }
            };
            window.addEventListener('scroll', handleScroll);

            // Smooth scroll
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>