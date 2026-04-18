<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'medecin') {
    header("Location: login.php");
    exit;
}

$pdo = connectDB();
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM medecin_dashboard WHERE user_id = ?");
$stmt->execute([$user_id]);
$dashboard = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT a.*, CONCAT(u.firstname, ' ', u.lastname) as patient_nom
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.medecin_id = ? AND a.status IN ('pending','confirmed')
    ORDER BY a.appointment_date ASC LIMIT 5
");
$stmt->execute([$user_id]);
$appointments = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM appointments WHERE medecin_id = ?");
$stmt->execute([$user_id]);
$total_rdv = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM appointments WHERE medecin_id = ? AND status = 'completed'");
$stmt->execute([$user_id]);
$rdv_termines = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE medecin_id = ?");
$stmt->execute([$user_id]);
$total_patients = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$notif_count = $stmt->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Médecin | TéléSanté+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f0f9ff; }
        .gradient-header { background: linear-gradient(120deg, #2563EB, #38B2AC); }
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
            <span class="bg-white/20 text-sm px-3 py-1 rounded-full">👨‍⚕️ Espace Médecin</span>
        </div>
        <div class="flex items-center gap-4">
            <?php if ($notif_count > 0): ?>
            <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">🔔 <?= $notif_count ?></span>
            <?php endif; ?>
            <span class="font-medium">Dr. <?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></span>
            <a href="profile.php" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm transition">Mon Profil</a>
            <a href="logout.php" class="bg-white text-blue-600 hover:bg-gray-100 px-4 py-2 rounded-full text-sm font-semibold transition">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">Bonjour, Dr. <?= htmlspecialchars($user['firstname']) ?> 👋</h1>
        <p class="text-gray-500 mt-1"><?= htmlspecialchars((isset($user['specialite']) ? $user['specialite'] : 'Médecin généraliste')) ?></p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="card p-6 stat-card border-l-4 border-blue-500">
            <div class="text-3xl mb-2">📅</div>
            <div class="text-2xl font-bold text-blue-600"><?= count($appointments) ?></div>
            <div class="text-gray-500 text-sm">RDV à venir</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-green-500">
            <div class="text-3xl mb-2">✅</div>
            <div class="text-2xl font-bold text-green-600"><?= $rdv_termines ?></div>
            <div class="text-gray-500 text-sm">Consultations terminées</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-purple-500">
            <div class="text-3xl mb-2">👥</div>
            <div class="text-2xl font-bold text-purple-600"><?= $total_patients ?></div>
            <div class="text-gray-500 text-sm">Patients suivis</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-orange-500">
            <div class="text-3xl mb-2">📊</div>
            <div class="text-2xl font-bold text-orange-600"><?= $total_rdv ?></div>
            <div class="text-gray-500 text-sm">Total rendez-vous</div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div class="mb-8">
        <a href="messagerie.php" class="card p-5 inline-flex items-center gap-4 hover:shadow-md transition group">
            <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center text-3xl group-hover:bg-blue-100 transition">💬</div>
            <div>
                <p class="font-bold text-gray-800">Messagerie patients</p>
                <p class="text-sm text-gray-500">Répondre aux messages de vos patients</p>
            </div>
            <span class="ml-4 text-blue-400 text-xl">→</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">📅 Prochains Rendez-vous</h2>
            <?php if (empty($appointments)): ?>
                <div class="text-center py-8 text-gray-400">
                    <div class="text-5xl mb-3">📭</div>
                    <p>Aucun rendez-vous à venir</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($appointments as $rdv): ?>
                    <div class="border border-gray-100 rounded-xl p-4 hover:border-blue-200 transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-gray-800">👤 <?= htmlspecialchars($rdv['patient_nom']) ?></p>
                                <p class="text-sm text-blue-600 mt-1">📆 <?= date('d/m/Y à H:i', strtotime($rdv['appointment_date'])) ?></p>
                                <?php if ($rdv['reason']): ?>
                                <p class="text-sm text-gray-500 mt-1">Motif : <?= htmlspecialchars($rdv['reason']) ?></p>
                                <?php endif; ?>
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
            <h2 class="text-xl font-bold text-gray-800 mb-5">👨‍⚕️ Mon Profil Médical</h2>
            <div class="space-y-3">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">Spécialité</span>
                    <span class="font-medium"><?= htmlspecialchars((isset($user['specialite']) ? $user['specialite'] : 'Non renseignée')) ?></span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">N° Ordre</span>
                    <span class="font-medium"><?= htmlspecialchars((isset($user['numero_ordre']) ? $user['numero_ordre'] : 'Non renseigné')) ?></span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">Hôpital affilié</span>
                    <span class="font-medium"><?= htmlspecialchars((isset($dashboard['hospital_affiliation']) ? $dashboard['hospital_affiliation'] : 'Non renseigné')) ?></span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">Disponibilité</span>
                    <span class="font-medium <?= ((isset($dashboard['disponibility']) ? $dashboard['disponibility'] : true)) ? 'text-green-600' : 'text-red-600' ?>">
                        <?= ((isset($dashboard['disponibility']) ? $dashboard['disponibility'] : true)) ? '✅ Disponible' : '❌ Indisponible' ?>
                    </span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-gray-500">Tarif consultation</span>
                    <span class="font-medium"><?= $dashboard['consultation_fee'] ? number_format($dashboard['consultation_fee'], 0) . ' FCFA' : 'Non renseigné' ?></span>
                </div>
            </div>
            <a href="profile.php" class="block mt-4 text-center bg-blue-50 hover:bg-blue-100 text-blue-600 py-2 rounded-lg text-sm transition">
                ✏️ Modifier mon profil
            </a>
        </div>
    </div>
</div>

<footer class="text-center py-6 mt-8 text-gray-400 text-sm">
    © 2025 TéléSanté+ — Votre santé, notre priorité
</footer>
</body>
</html>
