<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();
$settings = getSettings($pdo);
$userId = 1;
$walletBalance = getUserWallet($pdo, $userId);
$message = '';
$messageClass = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $method = trim($_POST['method'] ?? '');
    $utr = trim($_POST['utr'] ?? '');
    $allowedMethods = ['upi', 'phonepe', 'paytm', 'gpay', 'bank'];

    if ($amount < floatval($settings['min_deposit'] ?? 100)) {
        $message = 'Amount must be at least ₹' . htmlspecialchars($settings['min_deposit'] ?? 100) . '.';
        $messageClass = 'error';
    } elseif (!in_array($method, $allowedMethods, true)) {
        $message = 'Please select a valid payment method.';
        $messageClass = 'error';
    } else {
        $proofFile = null;
        if (!empty($_FILES['proof']['name'])) {
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = basename($_FILES['proof']['name']);
            $targetName = 'deposit_' . time() . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename);
            $targetPath = $uploadDir . '/' . $targetName;
            if (move_uploaded_file($_FILES['proof']['tmp_name'], $targetPath)) {
                $proofFile = $targetName;
            }
        }

        $stmt = $pdo->prepare('INSERT INTO deposits (user_id, amount, method, utr, proof, status) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $amount, $method, $utr, $proofFile, 'pending']);

        $message = 'Recharge request submitted successfully. Admin will approve it soon.';
        $walletBalance = getUserWallet($pdo, $userId);
    }
}

$depositRecords = $pdo->prepare('SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$depositRecords->execute([$userId]);
$depositRecords = $depositRecords->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Recharge Wallet</title>
  <link rel="stylesheet" href="styles.css" />
</head>
<body>
  <main class="app">
    <section class="chart-card" style="max-width:760px; margin:auto;">
      <h1>Recharge Wallet</h1>
      <p>Current Balance: <strong>₹<?= number_format($walletBalance, 2) ?></strong></p>

      <?php if ($message): ?>
        <div class="status <?= htmlspecialchars($messageClass) ?>" style="margin-bottom:16px;">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" style="display:grid; gap:14px;">
        <label>Amount</label>
        <input type="number" name="amount" min="<?= htmlspecialchars($settings['min_deposit'] ?? '100') ?>" step="1" value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" required />

        <label>Payment Method</label>
        <select name="method" required>
          <option value="">Select method</option>
          <option value="upi" <?= (($_POST['method'] ?? '') === 'upi') ? 'selected' : '' ?>>UPI</option>
          <option value="phonepe" <?= (($_POST['method'] ?? '') === 'phonepe') ? 'selected' : '' ?>>PhonePe</option>
          <option value="paytm" <?= (($_POST['method'] ?? '') === 'paytm') ? 'selected' : '' ?>>Paytm</option>
          <option value="gpay" <?= (($_POST['method'] ?? '') === 'gpay') ? 'selected' : '' ?>>GPay</option>
          <option value="bank" <?= (($_POST['method'] ?? '') === 'bank') ? 'selected' : '' ?>>Bank</option>
        </select>

        <label>UTR / Reference</label>
        <input type="text" name="utr" value="<?= htmlspecialchars($_POST['utr'] ?? '') ?>" placeholder="Enter transaction UTR or ref number" />

        <label>Upload Payment Proof</label>
        <input type="file" name="proof" accept="image/*" />

        <button type="submit" class="save-btn">Submit Recharge Request</button>
      </form>

      <section class="period-card" style="margin-top:24px;">
        <h2>Recent Recharge Requests</h2>
        <table>
          <thead>
            <tr>
              <th>Amount</th>
              <th>Status</th>
              <th>Method</th>
              <th>UTR</th>
              <th>Requested</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($depositRecords as $deposit): ?>
              <tr>
                <td>₹<?= number_format($deposit['amount'], 2) ?></td>
                <td><?= htmlspecialchars($deposit['status']) ?></td>
                <td><?= htmlspecialchars($deposit['method']) ?></td>
                <td><?= htmlspecialchars($deposit['utr'] ?: '—') ?></td>
                <td><?= htmlspecialchars($deposit['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    </section>
  </main>
</body>
</html>
