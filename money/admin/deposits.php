<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();
$deposits = $pdo->query('SELECT d.*, u.username, u.email FROM deposits d JOIN users u ON u.id = d.user_id ORDER BY d.created_at DESC')->fetchAll();
$adminName = getAdminName($pdo, $_SESSION['admin_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Deposit Requests</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <header>
      <h1>Deposit Requests</h1>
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
      <h2>Pending & Approved Requests</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>User</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Status</th>
            <th>UTR</th>
            <th>Proof</th>
            <th>Requested</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($deposits as $deposit): ?>
            <tr>
              <td><?= htmlspecialchars($deposit['id']) ?></td>
              <td><?= htmlspecialchars($deposit['username']) ?> (<?= htmlspecialchars($deposit['email']) ?>)</td>
              <td>₹<?= number_format($deposit['amount'], 2) ?></td>
              <td><?= htmlspecialchars($deposit['method']) ?></td>
              <td><?= htmlspecialchars($deposit['status']) ?></td>
              <td><?= htmlspecialchars($deposit['utr'] ?: '—') ?></td>
              <td>
                <?php if ($deposit['proof']): ?>
                  <a href="../uploads/<?= urlencode($deposit['proof']) ?>" target="_blank">View</a>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($deposit['created_at']) ?></td>
              <td>
                <?php if ($deposit['status'] === 'pending'): ?>
                  <form action="approve_deposit.php" method="post" style="display:inline-block; margin-bottom:4px;">
                    <input type="hidden" name="deposit_id" value="<?= htmlspecialchars($deposit['id']) ?>" />
                    <button type="submit" name="action" value="approve">Approve</button>
                  </form>
                  <form action="approve_deposit.php" method="post" style="display:inline-block;">
                    <input type="hidden" name="deposit_id" value="<?= htmlspecialchars($deposit['id']) ?>" />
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
