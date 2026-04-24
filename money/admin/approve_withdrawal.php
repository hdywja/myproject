<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: withdrawals.php');
    exit;
}

$withdrawalId = isset($_POST['withdrawal_id']) ? (int) $_POST['withdrawal_id'] : 0;
$action = $_POST['action'] ?? '';

if ($withdrawalId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    header('Location: withdrawals.php');
    exit;
}

if ($action === 'approve') {
    approveWithdrawalRequest($pdo, $withdrawalId);
} elseif ($action === 'reject') {
    rejectWithdrawalRequest($pdo, $withdrawalId);
}

header('Location: withdrawals.php');
exit;
