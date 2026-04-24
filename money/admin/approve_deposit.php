<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: deposits.php');
    exit;
}

$depositId = intval($_POST['deposit_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($depositId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    header('Location: deposits.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM deposits WHERE id = ?');
$stmt->execute([$depositId]);
$deposit = $stmt->fetch();

if (!$deposit || $deposit['status'] !== 'pending') {
    header('Location: deposits.php');
    exit;
}

if ($action === 'approve') {
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare('UPDATE deposits SET status = ?, updated_at = NOW() WHERE id = ?');
        $update->execute(['approved', $depositId]);

        $walletUpdate = $pdo->prepare('UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?');
        $walletUpdate->execute([$deposit['amount'], $deposit['user_id']]);

        $transaction = $pdo->prepare('INSERT INTO transactions (user_id, type, amount, note) VALUES (?, ?, ?, ?)');
        $transaction->execute([$deposit['user_id'], 'deposit', $deposit['amount'], 'Admin approved deposit']);

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
    }
} else {
    $stmt = $pdo->prepare('UPDATE deposits SET status = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute(['rejected', $depositId]);
}

header('Location: deposits.php');
exit;
