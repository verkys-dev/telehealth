<?php
    session_start();
    require_once 'config/database.php';

    if (! isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
    }

    $pdo       = connectDB();
    $user_id   = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];

    // Récupérer l'utilisateur connecté
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    // Envoi d'un message
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ! empty($_POST['message_text']) && ! empty($_POST['receiver_id'])) {
    $receiver_id  = intval($_POST['receiver_id']);
    $message_text = trim($_POST['message_text']);

    if ($message_text && $receiver_id) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $receiver_id, $message_text]);

        // Notification pour le destinataire
        $notif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'message')");
        $notif->execute([
            $receiver_id,
            "Nouveau message",
            ($user_type === 'medecin' ? "Dr. " : "") . $user['firstname'] . " " . $user['lastname'] . " vous a envoyé un message.",
        ]);
    }
    // Rediriger pour éviter re-soumission
    $redirect_id = $receiver_id;
    header("Location: messagerie.php?with=" . $redirect_id);
    exit;
    }

    // Marquer les messages reçus comme lus si on est dans une conversation
    $with_id = isset($_GET['with']) ? intval($_GET['with']) : null;
    if ($with_id) {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$with_id, $user_id]);
    }

    // Récupérer la liste des interlocuteurs (contacts)
    // Patient voit les médecins avec qui il a eu des RDV
    // Médecin voit ses patients
    if ($user_type === 'patient') {
    $contacts_stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.firstname, u.lastname, u.specialite, u.user_type,
            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread
        FROM users u
        JOIN appointments a ON (a.medecin_id = u.id AND a.patient_id = ?)
        WHERE u.user_type = 'medecin'
        ORDER BY u.lastname
    ");
    $contacts_stmt->execute([$user_id, $user_id]);
    } else {
    $contacts_stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.firstname, u.lastname, u.user_type,
            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread
        FROM users u
        JOIN appointments a ON (a.patient_id = u.id AND a.medecin_id = ?)
        WHERE u.user_type = 'patient'
        ORDER BY u.lastname
    ");
    $contacts_stmt->execute([$user_id, $user_id]);
    }
    $contacts = $contacts_stmt->fetchAll();

    // Aussi ajouter les contacts qui ont envoyé des messages directs (hors RDV)
    $msg_contacts_stmt = $pdo->prepare("
    SELECT DISTINCT u.id, u.firstname, u.lastname, u.specialite, u.user_type,
        (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread
    FROM users u
    WHERE u.id IN (
        SELECT DISTINCT sender_id FROM messages WHERE receiver_id = ?
        UNION
        SELECT DISTINCT receiver_id FROM messages WHERE sender_id = ?
    ) AND u.id != ?
");
    $msg_contacts_stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $msg_contacts = $msg_contacts_stmt->fetchAll();

    // Fusionner sans doublons
    $contact_ids = array_column($contacts, 'id');
    foreach ($msg_contacts as $mc) {
    if (! in_array($mc['id'], $contact_ids)) {
        $contacts[]    = $mc;
        $contact_ids[] = $mc['id'];
    }
    }

    // Si patient sans RDV, montrer tous les médecins pour pouvoir écrire
    if ($user_type === 'patient' && empty($contacts)) {
    $all_medecins = $pdo->query("SELECT id, firstname, lastname, specialite, user_type, 0 as unread FROM users WHERE user_type = 'medecin' AND status = 'active' ORDER BY lastname")->fetchAll();
    $contacts     = $all_medecins;
    }

    // Récupérer la conversation active
    $conversation  = [];
    $interlocuteur = null;
    if ($with_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$with_id]);
    $interlocuteur = $stmt->fetch();

    $conv_stmt = $pdo->prepare("
        SELECT m.*,
            CONCAT(u.firstname, ' ', u.lastname) as sender_nom,
            u.user_type as sender_type
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?)
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $conv_stmt->execute([$user_id, $with_id, $with_id, $user_id]);
    $conversation = $conv_stmt->fetchAll();
    }
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie | TéléSanté+</title>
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

    .contact-item {
        border-radius: 12px;
        cursor: pointer;
        transition: background 0.15s;
    }

    .contact-item:hover {
        background: #f0fdf4;
    }

    .contact-item.active {
        background: #d1fae5;
    }

    .msg-sent {
        background: #38B2AC;
        color: white;
        border-radius: 18px 18px 4px 18px;
    }

    .msg-received {
        background: #f1f5f9;
        color: #1e293b;
        border-radius: 18px 18px 18px 4px;
    }

    .messages-container {
        height: calc(100vh - 340px);
        min-height: 300px;
        overflow-y: auto;
    }

    textarea {
        resize: none;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
    }

    textarea:focus {
        outline: none;
        border-color: #38B2AC;
    }

    .badge-unread {
        background: #ef4444;
        color: white;
        font-size: 11px;
        padding: 1px 7px;
        border-radius: 99px;
    }
    </style>
</head>

<body>

    <nav class="gradient-header text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <span class="text-2xl font-bold">TéléSanté+</span>
                <span class="bg-white/20 text-sm px-3 py-1 rounded-full">💬 Messagerie</span>
            </div>
            <div class="flex items-center gap-4">
                <span class="font-medium">👤
                    <?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></span>
                <a href="<?php echo $user_type ?>_dashboard.php"
                    class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm transition">← Mon Espace</a>
                <a href="logout.php"
                    class="bg-white text-teal-600 hover:bg-gray-100 px-4 py-2 rounded-full text-sm font-semibold transition">Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6" style="height: calc(100vh - 200px);">

            <!-- Liste des contacts -->
            <div class="card p-4 flex flex-col">
                <h2 class="text-lg font-bold text-gray-800 mb-4">💬 Conversations</h2>

                <?php if (empty($contacts)): ?>
                <div class="text-center py-8 text-gray-400">
                    <div class="text-4xl mb-2">👥</div>
                    <p class="text-sm">Aucun contact disponible</p>
                    <?php if ($user_type === 'patient'): ?>
                    <a href="prendre_rdv.php"
                        class="mt-3 inline-block bg-teal-500 text-white px-4 py-2 rounded-lg text-sm">Prendre un RDV</a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="space-y-1 overflow-y-auto flex-1">
                    <?php foreach ($contacts as $contact): ?>
                    <a href="messagerie.php?with=<?php echo $contact['id'] ?>"
                        class="contact-item flex items-center gap-3 p-3 <?php echo $with_id == $contact['id'] ? 'active' : '' ?>">
                        <div
                            class="w-10 h-10 rounded-full bg-teal-100 flex items-center justify-center text-teal-600 font-bold text-sm flex-shrink-0">
                            <?php echo strtoupper(substr($contact['firstname'], 0, 1) . substr($contact['lastname'], 0, 1)) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-800 text-sm truncate">
                                <?php echo $contact['user_type'] === 'medecin' ? 'Dr. ' : '' ?><?php echo htmlspecialchars($contact['firstname'] . ' ' . $contact['lastname']) ?>
                            </p>
                            <p class="text-xs text-gray-400 truncate">
                                <?php echo htmlspecialchars(isset($contact['specialite']) ? $contact['specialite'] : ucfirst($contact['user_type'])) ?>
                            </p>
                        </div>
                        <?php if ($contact['unread'] > 0): ?>
                        <span class="badge-unread"><?php echo $contact['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Zone de conversation -->
            <div class="lg:col-span-2 card flex flex-col" style="height: calc(100vh - 200px);">
                <?php if ($interlocuteur): ?>

                <!-- En-tête conversation -->
                <div class="p-4 border-b border-gray-100 flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-full bg-teal-100 flex items-center justify-center text-teal-600 font-bold">
                        <?php echo strtoupper(substr($interlocuteur['firstname'], 0, 1) . substr($interlocuteur['lastname'], 0, 1)) ?>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-800">
                            <?php echo $interlocuteur['user_type'] === 'medecin' ? 'Dr. ' : '' ?><?php echo htmlspecialchars($interlocuteur['firstname'] . ' ' . $interlocuteur['lastname']) ?>
                        </p>
                        <p class="text-xs text-gray-400">
                            <?php echo htmlspecialchars(isset($interlocuteur['specialite']) ? $interlocuteur['specialite'] : ucfirst($interlocuteur['user_type'])) ?>
                        </p>
                    </div>
                </div>

                <!-- Messages -->
                <div class="messages-container flex-1 p-4 space-y-3" id="messages-box">
                    <?php if (empty($conversation)): ?>
                    <div class="text-center py-12 text-gray-400">
                        <div class="text-4xl mb-2">💬</div>
                        <p class="text-sm">Aucun message pour l'instant.<br>Envoyez le premier message !</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($conversation as $msg): ?>
                    <div class="flex <?php echo $msg['sender_id'] == $user_id ? 'justify-end' : 'justify-start' ?>">
                        <div class="max-w-xs lg:max-w-md">
                            <div
                                class="<?php echo $msg['sender_id'] == $user_id ? 'msg-sent' : 'msg-received' ?> px-4 py-3 text-sm">
                                <?php echo nl2br(htmlspecialchars($msg['message_text'])) ?>
                            </div>
                            <p
                                class="text-xs text-gray-400 mt-1 <?php echo $msg['sender_id'] == $user_id ? 'text-right' : 'text-left' ?>">
                                <?php echo date('d/m/Y à H:i', strtotime($msg['created_at'])) ?>
                                <?php if ($msg['sender_id'] == $user_id && $msg['is_read']): ?>
                                <span class="text-teal-400 ml-1">✓✓</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Zone de saisie -->
                <div class="p-4 border-t border-gray-100">
                    <form method="POST" action="messagerie.php?with=<?php echo $with_id ?>" class="flex gap-3">
                        <input type="hidden" name="receiver_id" value="<?php echo $with_id ?>">
                        <textarea name="message_text" rows="2" placeholder="Écrivez votre message..." class="flex-1"
                            onkeydown="if(event.key==='Enter' && !event.shiftKey){event.preventDefault();this.form.submit();}"
                            required></textarea>
                        <button type="submit"
                            class="bg-teal-500 hover:bg-teal-600 text-white px-5 py-2 rounded-xl font-semibold transition flex items-center gap-2 self-end">
                            <span>Envoyer</span>
                            <span>➤</span>
                        </button>
                    </form>
                    <p class="text-xs text-gray-400 mt-1">Appuyez sur Entrée pour envoyer, Shift+Entrée pour un saut de
                        ligne</p>
                </div>

                <?php else: ?>
                <!-- Pas de conversation sélectionnée -->
                <div class="flex-1 flex items-center justify-center text-gray-400">
                    <div class="text-center">
                        <div class="text-6xl mb-4">💬</div>
                        <p class="text-lg font-medium text-gray-500">Sélectionnez une conversation</p>
                        <p class="text-sm mt-1">Choisissez un contact à gauche pour commencer à discuter</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    // Auto-scroll vers le bas des messages
    const box = document.getElementById('messages-box');
    if (box) box.scrollTop = box.scrollHeight;
    </script>
</body>

</html>