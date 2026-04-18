<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pdo = connectDB();
$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = htmlspecialchars(trim((isset($_POST['firstname']) ? $_POST['firstname'] : '')));
    $lastname = htmlspecialchars(trim((isset($_POST['lastname']) ? $_POST['lastname'] : '')));
    $phone = htmlspecialchars(trim((isset($_POST['phone']) ? $_POST['phone'] : '')));

    try {
        $stmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ?, phone = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$firstname, $lastname, $phone, $user_id]);

        if ($user['user_type'] === 'patient') {
            $blood_type = htmlspecialchars(trim((isset($_POST['blood_type']) ? $_POST['blood_type'] : '')));
            $allergies = htmlspecialchars(trim((isset($_POST['allergies']) ? $_POST['allergies'] : '')));
            $current_medications = htmlspecialchars(trim((isset($_POST['current_medications']) ? $_POST['current_medications'] : '')));
            $medical_history = htmlspecialchars(trim((isset($_POST['medical_history']) ? $_POST['medical_history'] : '')));
            $emergency_contact_name = htmlspecialchars(trim((isset($_POST['emergency_contact_name']) ? $_POST['emergency_contact_name'] : '')));
            $emergency_contact_phone = htmlspecialchars(trim((isset($_POST['emergency_contact_phone']) ? $_POST['emergency_contact_phone'] : '')));

            $stmt = $pdo->prepare("SELECT id FROM patient_dashboard WHERE user_id = ?");
            $stmt->execute([$user_id]);
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->prepare("UPDATE patient_dashboard SET blood_type=?, allergies=?, current_medications=?, medical_history=?, emergency_contact_name=?, emergency_contact_phone=?, updated_at=NOW() WHERE user_id=?");
                $stmt->execute([$blood_type, $allergies, $current_medications, $medical_history, $emergency_contact_name, $emergency_contact_phone, $user_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO patient_dashboard (user_id, blood_type, allergies, current_medications, medical_history, emergency_contact_name, emergency_contact_phone) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$user_id, $blood_type, $allergies, $current_medications, $medical_history, $emergency_contact_name, $emergency_contact_phone]);
            }
        } elseif ($user['user_type'] === 'medecin') {
            $hospital_affiliation = htmlspecialchars(trim((isset($_POST['hospital_affiliation']) ? $_POST['hospital_affiliation'] : '')));
            $consultation_fee = floatval((isset($_POST['consultation_fee']) ? $_POST['consultation_fee'] : 0));
            $consultation_hours = htmlspecialchars(trim((isset($_POST['consultation_hours']) ? $_POST['consultation_hours'] : '')));

            $stmt = $pdo->prepare("SELECT id FROM medecin_dashboard WHERE user_id = ?");
            $stmt->execute([$user_id]);
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->prepare("UPDATE medecin_dashboard SET hospital_affiliation=?, consultation_fee=?, consultation_hours=?, updated_at=NOW() WHERE user_id=?");
                $stmt->execute([$hospital_affiliation, $consultation_fee, $consultation_hours, $user_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO medecin_dashboard (user_id, hospital_affiliation, consultation_fee, consultation_hours) VALUES (?,?,?,?)");
                $stmt->execute([$user_id, $hospital_affiliation, $consultation_fee, $consultation_hours]);
            }
        }

        $success = "Profil mis à jour avec succès !";
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la mise à jour.";
    }
}

$dashboard = null;
if ($user['user_type'] === 'patient') {
    $stmt = $pdo->prepare("SELECT * FROM patient_dashboard WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $dashboard = $stmt->fetch();
} elseif ($user['user_type'] === 'medecin') {
    $stmt = $pdo->prepare("SELECT * FROM medecin_dashboard WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $dashboard = $stmt->fetch();
}

$dashboard_link = $user['user_type'] === 'patient' ? 'patient_dashboard.php' : ($user['user_type'] === 'medecin' ? 'medecin_dashboard.php' : 'admin_dashboard.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil | TéléSanté+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f0fdf4; }
        .gradient-header { background: linear-gradient(120deg, #48BB78, #38B2AC); }
        .card { background: white; border-radius: 16px; box-shadow: 0 2px 15px rgba(0,0,0,0.07); }
        input, textarea, select { transition: border-color 0.2s; }
        input:focus, textarea:focus { outline: none; border-color: #38B2AC; box-shadow: 0 0 0 3px rgba(56,178,172,0.1); }
    </style>
</head>
<body>

<nav class="gradient-header text-white shadow-lg">
    <div class="max-w-4xl mx-auto px-4 py-4 flex justify-between items-center">
        <div class="flex items-center gap-3">
            <span class="text-2xl font-bold">TéléSanté+</span>
            <span class="bg-white/20 text-sm px-3 py-1 rounded-full">Mon Profil</span>
        </div>
        <div class="flex items-center gap-4">
            <a href="<?= $dashboard_link ?>" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm transition">← Tableau de bord</a>
            <a href="logout.php" class="bg-white text-teal-600 hover:bg-gray-100 px-4 py-2 rounded-full text-sm font-semibold transition">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-8">Mon Profil ✏️</h1>

    <?php if ($success): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl">
        ✅ <?= $success ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl">
        ❌ <?= $error ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <!-- Informations générales -->
        <div class="card p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">👤 Informations Personnelles</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Prénom</label>
                    <input type="text" name="firstname" value="<?= htmlspecialchars($user['firstname']) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
                    <input type="text" name="lastname" value="<?= htmlspecialchars($user['lastname']) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled
                        class="w-full px-4 py-2 border border-gray-100 rounded-lg bg-gray-50 text-gray-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars((isset($user['phone']) ? $user['phone'] : '')) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
            </div>
        </div>

        <?php if ($user['user_type'] === 'patient'): ?>
        <!-- Infos médicales patient -->
        <div class="card p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">🏥 Informations Médicales</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Groupe sanguin</label>
                    <select name="blood_type" class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                        <option value="">Sélectionner</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                        <option value="<?= $bt ?>" <?= ((isset($dashboard['blood_type']) ? $dashboard['blood_type'] : '')) === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact d'urgence (Nom)</label>
                    <input type="text" name="emergency_contact_name" value="<?= htmlspecialchars((isset($dashboard['emergency_contact_name']) ? $dashboard['emergency_contact_name'] : '')) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact d'urgence (Téléphone)</label>
                    <input type="tel" name="emergency_contact_phone" value="<?= htmlspecialchars((isset($dashboard['emergency_contact_phone']) ? $dashboard['emergency_contact_phone'] : '')) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Allergies</label>
                    <input type="text" name="allergies" value="<?= htmlspecialchars((isset($dashboard['allergies']) ? $dashboard['allergies'] : '')) ?>"
                        placeholder="Ex: Pénicilline, arachides..."
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Médicaments actuels</label>
                    <input type="text" name="current_medications" value="<?= htmlspecialchars((isset($dashboard['current_medications']) ? $dashboard['current_medications'] : '')) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Antécédents médicaux</label>
                    <textarea name="medical_history" rows="4" placeholder="Décrivez vos antécédents médicaux..."
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg resize-none"><?= htmlspecialchars((isset($dashboard['medical_history']) ? $dashboard['medical_history'] : '')) ?></textarea>
                </div>
            </div>
        </div>

        <?php elseif ($user['user_type'] === 'medecin'): ?>
        <!-- Infos médecin -->
        <div class="card p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-5">👨‍⚕️ Informations Professionnelles</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Hôpital / Clinique affilié(e)</label>
                    <input type="text" name="hospital_affiliation" value="<?= htmlspecialchars((isset($dashboard['hospital_affiliation']) ? $dashboard['hospital_affiliation'] : '')) ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tarif consultation (FCFA)</label>
                    <input type="number" name="consultation_fee" value="<?= (isset($dashboard['consultation_fee']) ? $dashboard['consultation_fee'] : '') ?>"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Horaires de consultation</label>
                    <input type="text" name="consultation_hours" value="<?= htmlspecialchars((isset($dashboard['consultation_hours']) ? $dashboard['consultation_hours'] : '')) ?>"
                        placeholder="Ex: Lun-Ven 8h-17h"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg">
                </div>
            </div>
        </div>
        <?php endif; ?>

        <button type="submit"
            class="w-full py-3 bg-gradient-to-r from-teal-500 to-blue-500 text-white rounded-xl font-semibold text-lg hover:opacity-90 transition">
            💾 Enregistrer les modifications
        </button>
    </form>
</div>

<footer class="text-center py-6 mt-8 text-gray-400 text-sm">
    © 2025 TéléSanté+ — Votre santé, notre priorité
</footer>
</body>
</html>
