<?php
require_once __DIR__ . '/../db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || !isset($payload['delta'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing delta amount']);
    exit;
}

$delta = floatval($payload['delta']);
$note = trim($payload['note'] ?? '');
$type = trim($payload['type'] ?? 'bet');
if ($type === '') {
    $type = 'bet';
}
$userId = 1;
$pdo = getPDO();

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?');
    $stmt->execute([$delta, $userId]);

    if ($delta !== 0.0) {
        $transactionType = 'bet';
        if (isset($payload['type']) && in_array($payload['type'], ['bet_win', 'bet_loss', 'bet_lock', 'deposit', 'payout'], true)) {
            $transactionType = $payload['type'];
        } elseif ($delta > 0) {
            $transactionType = 'bet_win';
        } else {
            $transactionType = 'bet_loss';
        }

        $stmt = $pdo->prepare('INSERT INTO transactions (user_id, type, amount, note) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $transactionType, abs($delta), $note]);
    }

    $pdo->commit();

    $stmt = $pdo->prepare('SELECT balance FROM wallets WHERE user_id = ?');
    $stmt->execute([$userId]);
    $balance = $stmt->fetchColumn();

    echo json_encode(['success' => true, 'balance' => floatval($balance)]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['error' => 'Could not update wallet', 'details' => $ex->getMessage()]);
}
