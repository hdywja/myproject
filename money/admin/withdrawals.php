<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();
$withdrawals = $pdo->query('SELECT w.*, u.username, u.email FROM withdraw_requests w JOIN users u ON u.id = w.user_id ORDER BY w.created_at DESC')->fetchAll();
$adminName = getAdminName($pdo, $_SESSION['admin_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Withdrawal Requests</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <header>
      <h1>Withdrawal Requests</h1>
      <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="deposits.php">Deposit Requests</a>
        <a href="withdrawals.php">Withdrawals</a>
        <a href="game_results.php">Game Results</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
      </nav>
    </header>

    <div class="card">
      <h2>Pending and Processed Withdrawals</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>User</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Details</th>
            <th>Status</th>
            <th>Requested</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($withdrawals as $withdrawal): ?>
            <tr>
              <td><?= htmlspecialchars($withdrawal['id']) ?></td>
              <td><?= htmlspecialchars($withdrawal['username']) ?> (<?= htmlspecialchars($withdrawal['email']) ?>)</td>
              <td>₹<?= number_format($withdrawal['amount'], 2) ?></td>
              <td><?= htmlspecialchars($withdrawal['method']) ?></td>
              <td><?= htmlspecialchars($withdrawal['details'] ?: '—') ?></td>
              <td><?= htmlspecialchars($withdrawal['status']) ?></td>
              <td><?= htmlspecialchars($withdrawal['created_at']) ?></td>
              <td>
                <?php if ($withdrawal['status'] === 'pending'): ?>
                  <form action="approve_withdrawal.php" method="post" style="display:inline-block; margin-bottom:4px;">
                    <input type="hidden" name="withdrawal_id" value="<?= htmlspecialchars($withdrawal['id']) ?>" />
                    <button type="submit" name="action" value="approve">Approve</button>
                  </form>
                  <form action="approve_withdrawal.php" method="post" style="display:inline-block;">
                    <input type="hidden" name="withdrawal_id" value="<?= htmlspecialchars($withdrawal['id']) ?>" />
                    <button type="submit" name="action" value="reject">Reject</button>
                  </form>
                <?php else: ?>
                  <small>No action</small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
