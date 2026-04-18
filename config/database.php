<?php
function connectDB() {
    // Détecte automatiquement si on est en local ou en ligne
    if ($_SERVER['HTTP_HOST'] === 'localhost') {
        // Config locale WAMP
        $host = 'localhost';
        $dbname = 'telesante_db';
        $username = 'root';
        $password = '';
    } else {
        // Config InfinityFree
        $host = 'sql107.infinityfree.com';
        $dbname = 'if0_41557578_telesante';
        $username = 'if0_41557578';
        $password = 'Verkys2025bj';
    }

    try {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $username,
            $password,
            array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            )
        );
        return $pdo;
    } catch(PDOException $e) {
        die("Erreur de connexion : " . $e->getMessage());
    }
}

function addUser($firstname, $lastname, $email, $password, $user_type) {
    $pdo = connectDB();
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->execute(array($email));
    if ($checkStmt->rowCount() > 0) {
        return false;
    }
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (firstname, lastname, email, password, user_type) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(array($firstname, $lastname, $email, $hashedPassword, $user_type));
    return $pdo->lastInsertId();
}
