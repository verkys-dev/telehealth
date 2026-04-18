<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$pdo = connectDB();

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'patient'");
$total_patients = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'medecin'");
$total_medecins = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM appointments");
$total_rdv = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM appointments WHERE status = 'pending'");
$rdv_pending = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10");
$recent_users = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT a.*,
           CONCAT(p.firstname, ' ', p.lastname) as patient_nom,
           CONCAT(m.firstname, ' ', m.lastname) as medecin_nom
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN users m ON a.medecin_id = m.id
    ORDER BY a.created_at DESC LIMIT 8
");
$recent_appointments = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM users WHERE user_type = 'medecin' ORDER BY created_at DESC");
$medecins = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration | TéléSanté+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f8fafc; }
        .gradient-header { background: linear-gradient(120deg, #1a202c, #2d3748); }
        .card { background: white; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.07); }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-4px); }
        .badge-pending { background: #FEF3C7; color: #D97706; }
        .badge-confirmed { background: #D1FAE5; color: #059669; }
        .badge-cancelled { background: #FEE2E2; color: #DC2626; }
        .badge-completed { background: #E0E7FF; color: #4338CA; }
        .badge-patient { background: #DBEAFE; color: #1D4ED8; }
        .badge-medecin { background: #D1FAE5; color: #059669; }
        .badge-admin { background: #FEE2E2; color: #DC2626; }
    </style>
</head>
<body>

<nav class="gradient-header text-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
        <div class="flex items-center gap-3">
            <span class="text-2xl font-bold">TéléSanté+</span>
            <span class="bg-white/20 text-sm px-3 py-1 rounded-full">🔧 Administration</span>
        </div>
        <div class="flex items-center gap-4">
            <span class="font-medium">⚙️ Admin</span>
            <a href="logout.php" class="bg-white text-gray-800 hover:bg-gray-100 px-4 py-2 rounded-full text-sm font-semibold transition">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">Tableau de Bord Admin 🔧</h1>
        <p class="text-gray-500 mt-1">Vue d'ensemble de la plateforme TéléSanté+</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="card p-6 stat-card border-l-4 border-blue-500">
            <div class="text-3xl mb-2">👥</div>
            <div class="text-3xl font-bold text-blue-600"><?= $total_patients ?></div>
            <div class="text-gray-500 text-sm">Patients inscrits</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-green-500">
            <div class="text-3xl mb-2">👨‍⚕️</div>
            <div class="text-3xl font-bold text-green-600"><?= $total_medecins ?></div>
            <div class="text-gray-500 text-sm">Médecins inscrits</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-purple-500">
            <div class="text-3xl mb-2">📅</div>
            <div class="text-3xl font-bold text-purple-600"><?= $total_rdv ?></div>
            <div class="text-gray-500 text-sm">Total rendez-vous</div>
        </div>
        <div class="card p-6 stat-card border-l-4 border-orange-500">
            <div class="text-3xl mb-2">⏳</div>
            <div class="text-3xl font-bold text-orange-600"><?= $rdv_pending ?></div>
            <div class="text-gray-500 text-sm">RDV en attente</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">👤 Utilisateurs récents</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left py-2 text-gray-500 font-medium">Nom</th>
                            <th class="text-left py-2 text-gray-500 font-medium">Email</th>
                            <th class="text-left py-2 text-gray-500 font-medium">Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $u): ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50 transition">
                            <td class="py-3 font-medium"><?= htmlspecialchars($u['firstname'] . ' ' . $u['lastname']) ?></td>
                            <td class="py-3 text-gray-500 text-xs"><?= htmlspecialchars($u['email']) ?></td>
                            <td class="py-3">
                                <span class="badge-<?= $u['user_type'] ?> text-xs px-2 py-1 rounded-full">
                                    <?= ucfirst($u['user_type']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">📅 Rendez-vous récents</h2>
            <?php if (empty($recent_appointments)): ?>
                <div class="text-center py-8 text-gray-400">
                    <div class="text-4xl mb-2">📭</div>
                    <p>Aucun rendez-vous</p>
                </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recent_appointments as $rdv): ?>
                <div class="border border-gray-100 rounded-xl p-3 hover:border-purple-200 transition">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="font-medium text-sm text-gray-800">
                                👤 <?= htmlspecialchars($rdv['patient_nom']) ?>
                                <span class="text-gray-400 mx-1">→</span>
                                Dr. <?= htmlspecialchars($rdv['medecin_nom']) ?>
                            </p>
                            <p class="text-xs text-gray-500">📆 <?= date('d/m/Y à H:i', strtotime($rdv['appointment_date'])) ?></p>
                        </div>
                        <span class="badge-<?= $rdv['status'] ?> text-xs px-2 py-1 rounded-full font-medium">
                            <?= ucfirst($rdv['status']) ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="card p-6 lg:col-span-2">
            <h2 class="text-xl font-bold text-gray-800 mb-5">👨‍⚕️ Médecins de la plateforme</h2>
            <?php if (empty($medecins)): ?>
                <div class="text-center py-8 text-gray-400">
                    <div class="text-4xl mb-2">👨‍⚕️</div>
                    <p>Aucun médecin inscrit</p>
                </div>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($medecins as $med): ?>
                <div class="border border-gray-100 rounded-xl p-4 hover:border-green-200 transition text-center">
                    <div class="text-4xl mb-2">👨‍⚕️</div>
                    <p class="font-semibold text-gray-800">Dr. <?= htmlspecialchars($med['firstname'] . ' ' . $med['lastname']) ?></p>
                    <p class="text-sm text-green-600"><?= htmlspecialchars((isset($med['specialite']) ? $med['specialite'] : 'Généraliste')) ?></p>
                    <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($med['email']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="text-center py-6 mt-8 text-gray-400 text-sm">
    © 2025 TéléSanté+ — Administration
</footer>
</body>
</html>
