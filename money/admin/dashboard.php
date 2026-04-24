<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();

$stats = [
    'users' => $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'pending_deposits' => $pdo->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn(),
    'approved_deposits' => $pdo->query("SELECT IFNULL(SUM(amount),0) FROM deposits WHERE status = 'approved'")->fetchColumn(),
    'pending_withdrawals' => $pdo->query("SELECT COUNT(*) FROM withdraw_requests WHERE status = 'pending'")->fetchColumn(),
$adminName = getAdminName($pdo, $_SESSION['admin_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <header>
      <h1>Admin Panel</h1>
      <p>Hello, <?= htmlspecialchars($adminName) ?>. Manage deposits, wallet approvals, results, and settings from here.</p>
      <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="deposits.php">Deposit Requests</a>
        <a href="withdrawals.php">Withdrawals</a>
        <a href="game_results.php">Game Results</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
      </nav>
    </header>

    <div class="grid">
      <div class="card">
        <h3>Total Users</h3>
        <p><?= htmlspecialchars($stats['users']) ?></p>
      </div>
      <div class="card">
        <h3>Pending Deposits</h3>
        <p><?= htmlspecialchars($stats['pending_deposits']) ?></p>
      </div>
      <div class="card">
        <h3>Pending Withdrawals</h3>
        <p><?= htmlspecialchars($stats['pending_withdrawals']) ?></p>
      </div>
      <div class="card">
        <h3>Approved Deposit Amount</h3>
        <p>₹<?= number_format($stats['approved_deposits'], 2) ?></p>
      </div>
      <div class="card">
        <h3>Total Wallet Balance</h3>
        <p>₹<?= number_format($stats['wallet_balance'], 2) ?></p>
      </div>
    </div>

    <div class="card">
      <h2>Latest Game Result</h2>
      <?php if ($lastResult): ?>
        <p><strong>Date:</strong> <?= htmlspecialchars($lastResult['result_date']) ?></p>
        <p><strong>Result:</strong> <?= htmlspecialchars(strtoupper($lastResult['result'])) ?></p>
        <p><strong>Note:</strong> <?= htmlspecialchars($lastResult['note'] ?: 'No note') ?></p>
      <?php else: ?>
        <p>No result has been set yet.</p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
