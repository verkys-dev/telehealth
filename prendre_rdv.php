<?php
    session_start();
    require_once 'config/database.php';

    if (! isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'patient') {
    header("Location: login.php");
    exit;
    }

    $pdo     = connectDB();
    $user_id = $_SESSION['user_id'];
    $success = '';
    $error   = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medecin_id       = intval($_POST['medecin_id']);
    $appointment_date = $_POST['appointment_date'];
    $reason           = trim($_POST['reason']);

    if (! $medecin_id || ! $appointment_date || ! $reason) {
        $error = "Veuillez remplir tous les champs.";
    } elseif (strtotime($appointment_date) < time()) {
        $error = "La date du rendez-vous doit etre dans le futur.";
    } else {
        $check = $pdo->prepare("SELECT id FROM appointments WHERE medecin_id = ? AND appointment_date = ? AND status NOT IN ('cancelled')");
        $check->execute([$medecin_id, $appointment_date]);
        if ($check->rowCount() > 0) {
            $error = "Ce medecin a deja un rendez-vous a cette date et heure.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, medecin_id, appointment_date, reason, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $medecin_id, $appointment_date, $reason]);
            $patient = $pdo->prepare("SELECT firstname, lastname FROM users WHERE id = ?");
            $patient->execute([$user_id]);
            $p     = $patient->fetch();
            $notif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'appointment')");
            $notif->execute([$medecin_id, "Nouveau rendez-vous", "Le patient " . $p['firstname'] . " " . $p['lastname'] . " a demande un rendez-vous."]);
            $success = "Votre demande de rendez-vous a ete envoyee avec succes !";
        }
    }
    }

    $medecins = $pdo->query("
    SELECT u.id, u.firstname, u.lastname, u.specialite, md.consultation_fee, md.rating
    FROM users u
    LEFT JOIN medecin_dashboard md ON md.user_id = u.id
    WHERE u.user_type = 'medecin' AND u.status = 'active'
    ORDER BY u.specialite, u.lastname
")->fetchAll();

    $mes_rdv_stmt = $pdo->prepare("
    SELECT a.*, CONCAT(u.firstname, ' ', u.lastname) as medecin_nom, u.specialite
    FROM appointments a
    JOIN users u ON a.medecin_id = u.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC LIMIT 10
");
    $mes_rdv_stmt->execute([$user_id]);
    $mes_rdv = $mes_rdv_stmt->fetchAll();

    $user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch();

    $selected_id = isset($_POST['medecin_id']) ? $_POST['medecin_id'] : '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prendre un Rendez-vous | TeleSante+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body {
        font-family: 'Outfit', sans-serif;
        background: #f0fdf4;
    }

    .gradient-header {
        background: linear-gradient(120deg, #48BB78, #38B2AC);
    }

    .card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.07);
    }

    .badge-pending {
        background: #FEF3C7;
        color: #D97706;
    }

    .badge-confirmed {
        background: #D1FAE5;
        color: #059669;
    }

    .badge-cancelled {
        background: #FEE2E2;
        color: #DC2626;
    }

    .badge-completed {
        background: #E0E7FF;
        color: #4338CA;
    }

    select,
    input[type="datetime-local"],
    textarea {
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 14px;
        width: 100%;
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
        background: white;
        transition: border-color 0.2s;
        box-sizing: border-box;
    }

    select:focus,
    input[type="datetime-local"]:focus,
    textarea:focus {
        outline: none;
        border-color: #38B2AC;
        box-shadow: 0 0 0 3px rgba(56, 178, 172, 0.1);
    }

    textarea {
        resize: none;
    }
    </style>
</head>

<body>
    <nav class="gradient-header text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <span class="text-2xl font-bold">TeleSante+</span>
                <span class="bg-white/20 text-sm px-3 py-1 rounded-full">Prise de Rendez-vous</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="patient_dashboard.php"
                    class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm transition">Mon Espace</a>
                <a href="logout.php"
                    class="bg-white text-teal-600 hover:bg-gray-100 px-4 py-2 rounded-full text-sm font-semibold transition">Deconnexion</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Prendre un rendez-vous</h1>
            <p class="text-gray-500 mt-1">Selectionnez un medecin, choisissez un creneau et decrivez votre motif</p>
        </div>

        <?php if ($success): ?>
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-xl">
            <?php echo htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl">
            <?php echo htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="card p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-6">Nouvelle demande</h2>
                <form method="POST" action="">

                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Choisir un medecin *</label>
                        <select name="medecin_id" id="medecin_select" onchange="afficherFiche(this)" required>
                            <option value="">-- Selectionnez un medecin --</option>
                            <?php foreach ($medecins as $med): ?>
                            <option value="<?php echo (int) $med['id'] ?>"
                                data-spec="<?php echo htmlspecialchars(isset($med['specialite']) ? $med['specialite'] : 'Generaliste', ENT_QUOTES) ?>"
                                data-fee="<?php echo $med['consultation_fee'] ? number_format($med['consultation_fee'], 0) . ' FCFA' : 'Non renseigne' ?>"
                                data-rating="<?php echo $med['rating'] ? number_format($med['rating'], 1) . '/5' : 'N/A' ?>"
                                data-init="<?php echo strtoupper(substr($med['firstname'], 0, 1) . substr($med['lastname'], 0, 1)) ?>"
                                data-nom="Dr. <?php echo htmlspecialchars($med['firstname'] . ' ' . $med['lastname'], ENT_QUOTES) ?>"
                                <?php echo($selected_id == $med['id']) ? 'selected' : '' ?>>Dr.
                                <?php echo htmlspecialchars($med['firstname'] . ' ' . $med['lastname']) ?><?php echo $med['specialite'] ? ' — ' . htmlspecialchars($med['specialite']) : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($medecins)): ?>
                        <p class="text-sm text-red-500 mt-2">Aucun medecin disponible pour le moment.</p>
                        <?php endif; ?>
                    </div>

                    <div id="fiche" class="mb-5 hidden">
                        <div class="bg-teal-50 border border-teal-100 rounded-xl p-4 flex items-center gap-4">
                            <div id="f-init"
                                class="w-12 h-12 rounded-full bg-teal-200 flex items-center justify-center text-teal-700 font-bold text-lg flex-shrink-0">
                            </div>
                            <div>
                                <p id="f-nom" class="font-semibold text-gray-800"></p>
                                <p id="f-spec" class="text-sm text-teal-600"></p>
                                <p class="text-xs text-gray-500 mt-1">Note : <span id="f-rating"></span> | Consultation
                                    : <span id="f-fee"></span></p>
                            </div>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Date et heure souhaitees *</label>
                        <input type="datetime-local" name="appointment_date"
                            value="<?php echo htmlspecialchars(isset($_POST['appointment_date']) ? $_POST['appointment_date'] : '') ?>"
                            min="<?php echo date('Y-m-d\TH:i') ?>" required>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Motif de la consultation *</label>
                        <textarea name="reason" rows="4"
                            placeholder="Decrivez brievement la raison de votre consultation..."
                            required><?php echo htmlspecialchars(isset($_POST['reason']) ? $_POST['reason'] : '') ?></textarea>
                    </div>

                    <button type="submit"
                        class="w-full bg-teal-500 hover:bg-teal-600 text-white font-semibold py-3 rounded-xl transition">
                        Envoyer la demande de rendez-vous
                    </button>
                </form>
            </div>

            <div class="card p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-5">Mes rendez-vous</h2>
                <?php if (empty($mes_rdv)): ?>
                <div class="text-center py-12 text-gray-400">
                    <p>Vous n'avez aucun rendez-vous pour le moment</p>
                </div>
                <?php else: ?>
                <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
                    <?php foreach ($mes_rdv as $rdv): ?>
                    <div class="border border-gray-100 rounded-xl p-4 hover:border-teal-200 transition">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <p class="font-semibold text-gray-800">Dr.
                                    <?php echo htmlspecialchars($rdv['medecin_nom']) ?>
                                </p>
                                <p class="text-sm text-gray-400">
                                    <?php echo htmlspecialchars(isset($rdv['specialite']) ? $rdv['specialite'] : 'Generaliste') ?>
                                </p>
                            </div>
                            <span class="badge-<?php echo $rdv['status'] ?> text-xs px-3 py-1 rounded-full font-medium">
                                <?php $labels = ['pending' => 'En attente', 'confirmed' => 'Confirme', 'cancelled' => 'Annule', 'completed' => 'Termine'];
                                echo isset($labels[$rdv['status']]) ? $labels[$rdv['status']] : ucfirst($rdv['status']); ?>
                            </span>
                        </div>
                        <p class="text-sm text-teal-600 font-medium">
                            <?php echo date('d/m/Y H:i', strtotime($rdv['appointment_date'])) ?></p>
                        <?php if ($rdv['reason']): ?>
                        <p class="text-xs text-gray-400 mt-2 italic">
                            "<?php echo htmlspecialchars(substr($rdv['reason'], 0, 100)) . (strlen($rdv['reason']) > 100 ? '...' : '') ?>"
                        </p>
                        <?php endif; ?>
                        <?php if ($rdv['notes']): ?>
                        <p class="text-xs text-blue-500 mt-2 bg-blue-50 rounded-lg px-3 py-2">Note :
                            <?php echo htmlspecialchars($rdv['notes']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="text-center py-6 mt-8 text-gray-400 text-sm">2025 TeleSante+</footer>

    <script>
    function afficherFiche(select) {
        var opt = select.options[select.selectedIndex];
        var fiche = document.getElementById('fiche');
        if (!select.value) {
            fiche.classList.add('hidden');
            return;
        }
        document.getElementById('f-init').textContent = opt.getAttribute('data-init');
        document.getElementById('f-nom').textContent = opt.getAttribute('data-nom');
        document.getElementById('f-spec').textContent = opt.getAttribute('data-spec');
        document.getElementById('f-rating').textContent = opt.getAttribute('data-rating');
        document.getElementById('f-fee').textContent = opt.getAttribute('data-fee');
        fiche.classList.remove('hidden');
    }
    window.addEventListener('load', function() {
        var sel = document.getElementById('medecin_select');
        if (sel && sel.value) afficherFiche(sel);
    });
    </script>
</body>

</html>