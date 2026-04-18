<?php
    session_start();
    require_once 'config/database.php';

    $error   = '';
    $success = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = htmlspecialchars(trim(isset($_POST['firstname']) ? $_POST['firstname'] : ''));
    $lastname  = htmlspecialchars(trim(isset($_POST['lastname']) ? $_POST['lastname'] : ''));
    $email     = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone     = htmlspecialchars(trim(isset($_POST['phone']) ? $_POST['phone'] : ''));
    $password         = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $user_type        = $_POST['user_type'];

    // Champs spécifiques pour les médecins
    $specialite   = isset($_POST['specialite']) ? htmlspecialchars(trim($_POST['specialite'])) : null;
    $numero_ordre = isset($_POST['numero_ordre']) ? htmlspecialchars(trim($_POST['numero_ordre'])) : null;

    if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($user_type)) {
        $error = "Tous les champs sont requis.";
    } elseif ($password !== $password_confirm) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } else {
        $pdo = connectDB();

        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Cette adresse email est déjà utilisée.";
        } else {
            $pdo->beginTransaction();
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insérer l'utilisateur
                $stmt = $pdo->prepare("INSERT INTO users (firstname, lastname, email, password, phone, user_type, specialite, numero_ordre) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$firstname, $lastname, $email, $hashed_password, $phone, $user_type, $specialite, $numero_ordre]);

                $user_id = $pdo->lastInsertId();

                // Créer le tableau de bord approprié
                if ($user_type === 'patient') {
                    $stmt = $pdo->prepare("INSERT INTO patient_dashboard (user_id) VALUES (?)");
                    $stmt->execute([$user_id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO medecin_dashboard (user_id) VALUES (?)");
                    $stmt->execute([$user_id]);
                }

                $pdo->commit();

                // Créer la session utilisateur
                $_SESSION['user_id']   = $user_id;
                $_SESSION['user_type'] = $user_type;

                // Rediriger vers le tableau de bord approprié
                header("Location: " . ($user_type === 'patient' ? 'patient_dashboard.php' : 'medecin_dashboard.php'));
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Une erreur est survenue lors de la création du compte.";
            }
        }
    }
    }
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription | TéléSanté+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body {
        font-family: 'Outfit', sans-serif;
    }

    .medical-gradient {
        background: linear-gradient(120deg, #48BB78, #38B2AC, #4299E1);
    }
    </style>
</head>

<body class="bg-gray-50">
    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <a href="index.php" class="flex justify-center mb-8">
                <span
                    class="text-4xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-teal-500 to-blue-500">
                    TéléSanté+
                </span>
            </a>
            <h2 class="text-center text-3xl font-bold text-gray-900">
                Créer votre compte
            </h2>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
                <?php if ($error): ?>
                <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded relative" role="alert">
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>

                <div class="mb-6">
                    <div class="flex justify-center space-x-4">
                        <button type="button" onclick="showForm('patient')"
                            class="px-4 py-2 text-sm font-medium text-white bg-teal-600 rounded-md hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500"
                            id="patientBtn">
                            Patient
                        </button>
                        <button type="button" onclick="showForm('medecin')"
                            class="px-4 py-2 text-sm font-medium text-teal-600 bg-white border border-teal-600 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500"
                            id="medecinBtn">
                            Médecin
                        </button>
                    </div>
                </div>

                <form class="space-y-6" action="register.php" method="POST" id="registrationForm">
                    <input type="hidden" name="user_type" id="user_type" value="patient">

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="firstname" class="block text-sm font-medium text-gray-700">Prénom</label>
                            <input type="text" name="firstname" id="firstname" required
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                        </div>

                        <div>
                            <label for="lastname" class="block text-sm font-medium text-gray-700">Nom</label>
                            <input type="text" name="lastname" id="lastname" required
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="email" id="email" required
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>
                        <input type="tel" name="phone" id="phone"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                    </div>

                    <!-- Champs spécifiques aux médecins -->
                    <div id="medecinFields" style="display: none;">
                        <div>
                            <label for="specialite" class="block text-sm font-medium text-gray-700">Spécialité</label>
                            <input type="text" name="specialite" id="specialite"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                        </div>

                        <div>
                            <label for="numero_ordre" class="block text-sm font-medium text-gray-700">Numéro
                                d'ordre</label>
                            <input type="text" name="numero_ordre" id="numero_ordre"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">Mot de passe</label>
                        <input type="password" name="password" id="password" required
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700">Confirmer le mot
                            de passe</label>
                        <input type="password" name="password_confirm" id="password_confirm" required
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                    </div>

                    <div>
                        <button type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white medical-gradient hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                            Créer mon compte
                        </button>
                    </div>
                </form>

                <div class="mt-6">
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-300"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white text-gray-500">
                                Déjà inscrit ?
                            </span>
                        </div>
                    </div>

                    <div class="mt-6">
                        <a href="login.php"
                            class="w-full flex justify-center py-2 px-4 border border-teal-500 rounded-md shadow-sm text-sm font-medium text-teal-600 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                            Se connecter
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function showForm(type) {
        const medecinFields = document.getElementById('medecinFields');
        const patientBtn = document.getElementById('patientBtn');
        const medecinBtn = document.getElementById('medecinBtn');
        const userTypeInput = document.getElementById('user_type');

        if (type === 'medecin') {
            medecinFields.style.display = 'block';
            medecinBtn.classList.remove('text-teal-600', 'bg-white');
            medecinBtn.classList.add('text-white', 'bg-teal-600');
            patientBtn.classList.add('text-teal-600', 'bg-white');
            patientBtn.classList.remove('text-white', 'bg-teal-600');
            document.getElementById('specialite').required = true;
            document.getElementById('numero_ordre').required = true;
        } else {
            medecinFields.style.display = 'none';
            patientBtn.classList.remove('text-teal-600', 'bg-white');
            patientBtn.classList.add('text-white', 'bg-teal-600');
            medecinBtn.classList.add('text-teal-600', 'bg-white');
            medecinBtn.classList.remove('text-white', 'bg-teal-600');
            document.getElementById('specialite').required = false;
            document.getElementById('numero_ordre').required = false;
        }

        userTypeInput.value = type;
    }
    </script>
</body>

</html>