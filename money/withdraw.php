<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$amount = isset($input['amount']) ? (float) $input['amount'] : (float) ($_POST['amount'] ?? 0);
$method = isset($input['method']) ? trim($input['method']) : trim($_POST['method'] ?? '');
$details = isset($input['details']) ? trim($input['details']) : trim($_POST['details'] ?? '');

if ($amount <= 0 || $amount < 100) {
    echo json_encode(['success' => false, 'error' => 'Enter a valid withdrawal amount of at least ₹100.']);
    exit;
}

$allowedMethods = ['bank', 'usdt', 'upi', 'phonepe', 'paytm', 'gpay'];
if (!in_array($method, $allowedMethods, true)) {
    echo json_encode(['success' => false, 'error' => 'Select a valid withdrawal method.']);
    exit;
}

$userId = 1;
$currentBalance = getUserWallet($pdo, $userId);
if ($amount > $currentBalance) {
    echo json_encode(['success' => false, 'error' => 'Insufficient wallet balance.']);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE wallets SET balance = balance - ?, updated_at = NOW() WHERE user_id = ?');
    $stmt->execute([$amount, $userId]);
    createWithdrawalRequest($pdo, $userId, $amount, $method, $details);
    $pdo->commit();

    $updatedBalance = getUserWallet($pdo, $userId);
    echo json_encode(['success' => true, 'balance' => (float) $updatedBalance]);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Unable to create withdrawal request.']);
    exit;
}
