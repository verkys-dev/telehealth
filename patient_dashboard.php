<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'patient') {
    header("Location: login.php");
    exit;
}

$pdo = connectDB();
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM patient_dashboard WHERE user_id = ?");
$stmt->execute([$user_id]);
$dashboard = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT a.*, CONCAT(u.firstname, ' ', u.lastname) as medecin_nom, u.specialite
    FROM appointments a
    JOIN users u ON a.medecin_id = u.id
    WHERE a.patient_id = ? AND a.status IN ('pending','confirmed')
    ORDER BY a.appointment_date ASC LIMIT 5
");
$stmt->execute([$user_id]);
$appointments = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT p.*, CONCAT(u.firstname, ' ', u.lastname) as medecin_nom
    FROM prescriptions p
    JOIN users u ON p.medecin_id = u.id
    WHERE p.patient_id = ?
    ORDER BY p.created_at DESC LIMIT 5
");
$stmt->execute([$user_id]);
$prescriptions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$notif_count = $stmt->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace Patient | TéléSanté+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f0fdf4; }
        .gradient-header { background: linear-gradient(120deg, #48BB78, #38B2AC); }
        .card { background: white; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.07); }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-4px); }
        .badge-pending { background: #FEF3C7; color: #D97706; }
        .badge-confirmed { background: #D1FAE5; color: #059669; }
        .badge-cancelled { background: #FEE2E2; color: #DC2626; }
        .badge-completed { background: #E0E7FF; color: #4338CA; }
    </style>
</head>
<body>

<nav class="gradient-header text-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
        <div class="flex items-center gap-3">
            <span class="text-2xl font-bold">TéléSanté+</span>
            <span class="bg-white/20 text-sm px-3 py-1 rounded-full">Espace Patient</span>
        </div>
        <div class="flex items-center gap-4">
            <?php if ($notif_count > 0): ?>
            <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">🔔 <?= $notif_count ?></span>
            <?php endif; ?>
            <span class="font-medium">👤 <?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></span>
            <a href="profile.php" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm transition">Mon Profil</a>
            <a href="logout.php" class="bg-white text-teal-600 hover:bg-gray-100 px-4 py-2 rounded-full text-sm font-semibold transition">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">Bonjour, <?= htmlspecialchars($user['firstname']) ?> 👋</h1>
        <p class="text-gray-500 mt-1">Bienvenue dans votre espace de santé personnel</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="card p-6 stat-card border-l-4 border-teal-500">
            <div class="text-3xl mb-2">📅</div>
            <div class="text-2xl font-bold text-teal-600"><?= count($appointments) ?></div>
            <div class="text-gray-500 text-sm">Rendez-vous à venir</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-blue-500">
            <div class="text-3xl mb-2">💊</div>
            <div class="text-2xl font-bold text-blue-600"><?= count($prescriptions) ?></div>
            <div class="text-gray-500 text-sm">Prescriptions</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-purple-500">
            <div class="text-3xl mb-2">🩺</div>
            <div class="text-2xl font-bold text-purple-600"><?= (isset($dashboard['blood_type']) ? $dashboard['blood_type'] : 'N/A') ?></div>
            <div class="text-gray-500 text-sm">Groupe sanguin</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-orange-500">
            <div class="text-3xl mb-2">🔔</div>
            <div class="text-2xl font-bold text-orange-600"><?= $notif_count ?></div>
            <div class="text-gray-500 text-sm">Notifications</div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
        <a href="prendre_rdv.php" class="card p-5 flex items-center gap-4 hover:shadow-md transition group">
            <div class="w-14 h-14 rounded-2xl bg-teal-50 flex items-center justify-center text-3xl group-hover:bg-teal-100 transition">📅</div>
            <div>
                <p class="font-bold text-gray-800">Prendre un rendez-vous</p>
                <p class="text-sm text-gray-500">Consultez un médecin en ligne</p>
            </div>
            <span class="ml-auto text-teal-400 text-xl">→</span>
        </a>
        <a href="messagerie.php" class="card p-5 flex items-center gap-4 hover:shadow-md transition group">
            <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center text-3xl group-hover:bg-blue-100 transition">💬</div>
            <div>
                <p class="font-bold text-gray-800">Messagerie</p>
                <p class="text-sm text-gray-500">Discutez avec votre médecin</p>
            </div>
            <span class="ml-auto text-blue-400 text-xl">→</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">📅 Mes Rendez-vous</h2>
            <?php if (empty($appointments)): ?>
                <div class="text-center py-8 text-gray-400">
                    <div class="text-5xl mb-3">📭</div>
                    <p>Aucun rendez-vous à venir</p>
                    <a href="prendre_rdv.php" class="mt-4 inline-block bg-teal-500 text-white px-5 py-2 rounded-lg text-sm font-semibold">+ Prendre un rendez-vous</a>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($appointments as $rdv): ?>
                    <div class="border border-gray-100 rounded-xl p-4 hover:border-teal-200 transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-800">Dr. <?= htmlspecialchars($rdv['medecin_nom']) ?></p>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars((isset($rdv['specialite']) ? $rdv['specialite'] : 'Généraliste')) ?></p>
                                <p class="text-sm text-teal-600 mt-1">📆 <?= date('d/m/Y à H:i', strtotime($rdv['appointment_date'])) ?></p>
                            </div>
                            <span class="badge-<?= $rdv['status'] ?> text-xs px-3 py-1 rounded-full font-medium">
                                <?= ucfirst($rdv['status']) ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">💊 Mes Prescriptions</h2>
            <?php if (empty($prescriptions)): ?>
                <div class="text-center py-8 text-gray-400">
                    <div class="text-5xl mb-3">📭</div>
                    <p>Aucune prescription</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($prescriptions as $presc): ?>
                    <div class="border border-gray-100 rounded-xl p-4">
                        <p class="font-semibold text-gray-800">💊 <?= htmlspecialchars($presc['medication_name']) ?></p>
                        <p class="text-sm text-gray-500">Dosage : <?= htmlspecialchars($presc['dosage']) ?></p>
                        <p class="text-sm text-gray-500">Fréquence : <?= htmlspecialchars($presc['frequency']) ?></p>
                        <p class="text-xs text-blue-500 mt-1">Dr. <?= htmlspecialchars($presc['medecin_nom']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">🏥 Mes Informations Médicales</h2>
            <?php if ($dashboard): ?>
            <div class="space-y-3">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">Groupe sanguin</span>
                    <span class="font-medium"><?= htmlspecialchars((isset($dashboard['blood_type']) ? $dashboard['blood_type'] : 'Non renseigné')) ?></span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">Allergies</span>
                    <span class="font-medium"><?= htmlspecialchars((isset($dashboard['allergies']) ? $dashboard['allergies'] : 'Aucune')) ?></span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">Contact urgence</span>
                    <span class="font-medium"><?= htmlspecialchars((isset($dashboard['emergency_contact_name']) ? $dashboard['emergency_contact_name'] : 'Non renseigné')) ?></span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-gray-500">Dernier bilan</span>
                    <span class="font-medium"><?= $dashboard['last_checkup_date'] ? date('d/m/Y', strtotime($dashboard['last_checkup_date'])) : 'Non renseigné' ?></span>
                </div>
            </div>
            <a href="profile.php" class="block mt-4 text-center bg-teal-50 hover:bg-teal-100 text-teal-600 py-2 rounded-lg text-sm transition">
                ✏️ Mettre à jour mes informations
            </a>
            <?php else: ?>
            <div class="text-center py-6 text-gray-400">
                <p>Informations non encore renseignées</p>
                <a href="profile.php" class="mt-3 inline-block bg-teal-500 text-white px-4 py-2 rounded-lg text-sm">Compléter mon profil</a>
            </div>
            <?php endif; ?>
        </div>

        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">📋 Antécédents Médicaux</h2>
            <?php if ($dashboard && $dashboard['medical_history']): ?>
            <div class="bg-gray-50 rounded-xl p-4 text-gray-700 text-sm leading-relaxed">
                <?= nl2br(htmlspecialchars($dashboard['medical_history'])) ?>
            </div>
            <?php else: ?>
            <div class="text-center py-6 text-gray-400">
                <div class="text-4xl mb-2">📝</div>
                <p>Aucun antécédent renseigné</p>
                <a href="profile.php" class="mt-3 inline-block bg-teal-500 text-white px-4 py-2 rounded-lg text-sm">Ajouter</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="text-center py-6 mt-8 text-gray-400 text-sm">
    © 2025 TéléSanté+ — Votre santé, notre priorité
</footer>
</body>
</html>
