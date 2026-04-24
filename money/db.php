<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'money_app');
define('DB_USER', 'root');
define('DB_PASS', '');

function getPDO() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Unknown database') !== false) {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } else {
            die('Database connection failed: ' . $e->getMessage());
        }
    }

    initDatabase($pdo);
    return $pdo;
}

function initDatabase(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS wallets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        balance DECIMAL(12,2) NOT NULL DEFAULT 0,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        name VARCHAR(100) PRIMARY KEY,
        value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS deposits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        method VARCHAR(100) NOT NULL,
        utr VARCHAR(255) DEFAULT NULL,
        proof VARCHAR(255) DEFAULT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS withdraw_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        method VARCHAR(100) NOT NULL,
        details VARCHAR(255) DEFAULT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type ENUM('deposit','bet_win','bet_loss','payout','withdrawal') NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        note TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("ALTER TABLE transactions MODIFY type ENUM('deposit','bet_win','bet_loss','payout','withdrawal') NOT NULL");

    $pdo->exec("CREATE TABLE IF NOT EXISTS game_results (
        id INT AUTO_INCREMENT PRIMARY KEY,
        result_date DATE NOT NULL UNIQUE,
        result ENUM('UP','DOWN','pending') NOT NULL DEFAULT 'pending',
        note VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("UPDATE game_results SET result = 'UP' WHERE result = 'win'");
    $pdo->exec("UPDATE game_results SET result = 'DOWN' WHERE result = 'loss'");
    $pdo->exec("ALTER TABLE game_results MODIFY result ENUM('UP','DOWN','pending') NOT NULL DEFAULT 'pending'");

    ensureAdminUser($pdo);
    ensureDefaultUser($pdo);
    ensureDefaultSettings($pdo);
    ensureUploadDirectory();
}

function ensureAdminUser(PDO $pdo) {
    $stmt = $pdo->query('SELECT COUNT(*) FROM admin_users');
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare('INSERT INTO admin_users (email, password, name) VALUES (?, ?, ?)');
        $stmt->execute(['admin@admin.com', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator']);
    }
}

function ensureDefaultUser(PDO $pdo) {
    $stmt = $pdo->query('SELECT COUNT(*) FROM users');
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare('INSERT INTO users (username, email) VALUES (?, ?)');
        $stmt->execute(['demo_user', 'demo@money.local']);
    }

    $stmt = $pdo->query('SELECT COUNT(*) FROM wallets');
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare('INSERT INTO wallets (user_id, balance) VALUES (?, ?)');
        $stmt->execute([1, 1000]);
    }
}

function ensureDefaultSettings(PDO $pdo) {
    $defaults = [
        'site_name' => 'Money Game',
        'min_deposit' => '100',
        'max_bet' => '100000',
        'upi_id' => 'candletrade@okaxis',
        'support_contact' => '+919999999999',
        'game_profit_percent' => '95',
        'maintenance_mode' => 'off'
    ];

    $stmt = $pdo->prepare('INSERT IGNORE INTO settings (name, value) VALUES (?, ?)');
    foreach ($defaults as $name => $value) {
        $stmt->execute([$name, $value]);
    }
}

function ensureUploadDirectory() {
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
}

function getSettings(PDO $pdo) {
    $stmt = $pdo->query('SELECT name, value FROM settings');
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['name']] = $row['value'];
    }
    return $settings;
}

function getSetting(PDO $pdo, string $name, $default = null) {
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE name = ?');
    $stmt->execute([$name]);
    $value = $stmt->fetchColumn();
    return $value !== false ? $value : $default;
}

function adminIsLoggedIn() {
    return !empty($_SESSION['admin_id']);
}

function requireAdmin() {
    if (!adminIsLoggedIn()) {
        header('Location: admin/login.php');
        exit;
    }
}

function getUserWallet(PDO $pdo, int $userId = 1) {
    $stmt = $pdo->prepare('SELECT balance FROM wallets WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() ?: 0;
}

function addWalletBalance(PDO $pdo, int $userId, float $amount) {
    $stmt = $pdo->prepare('UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?');
    $stmt->execute([$amount, $userId]);
}

function addTransaction(PDO $pdo, int $userId, string $type, float $amount, string $note = null) {
    $stmt = $pdo->prepare('INSERT INTO transactions (user_id, type, amount, note) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $type, $amount, $note]);
}

function createWithdrawalRequest(PDO $pdo, int $userId, float $amount, string $method, string $details = null) {
    $stmt = $pdo->prepare('INSERT INTO withdraw_requests (user_id, amount, method, details, status) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $amount, $method, $details, 'pending']);
    addTransaction($pdo, $userId, 'withdrawal', $amount, 'Withdrawal request created');
}

function approveWithdrawalRequest(PDO $pdo, int $requestId) {
    $stmt = $pdo->prepare('UPDATE withdraw_requests SET status = ?, updated_at = NOW() WHERE id = ? AND status = ?');
    $stmt->execute(['approved', $requestId, 'pending']);
}

function rejectWithdrawalRequest(PDO $pdo, int $requestId) {
    $stmt = $pdo->prepare('SELECT user_id, amount FROM withdraw_requests WHERE id = ? AND status = ?');
    $stmt->execute([$requestId, 'pending']);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$request) {
        return false;
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE withdraw_requests SET status = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute(['rejected', $requestId]);
    $stmt = $pdo->prepare('UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?');
    $stmt->execute([$request['amount'], $request['user_id']]);
    addTransaction($pdo, $request['user_id'], 'payout', $request['amount'], 'Withdrawal request rejected, refunded to wallet');
    $pdo->commit();
    return true;
}

function getAdminName(PDO $pdo, int $adminId) {
    $stmt = $pdo->prepare('SELECT name FROM admin_users WHERE id = ?');
    $stmt->execute([$adminId]);
    return $stmt->fetchColumn();
}
