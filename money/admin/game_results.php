<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultDate = trim($_POST['result_date'] ?? date('Y-m-d'));
    $result = trim($_POST['result'] ?? 'pending');
    $note = trim($_POST['note'] ?? '');

    if (!in_array($result, ['UP', 'DOWN', 'pending'], true)) {
        $message = 'Invalid result selected.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM game_results WHERE result_date = ?');
        $stmt->execute([$resultDate]);
        $existing = $stmt->fetch();

        if ($existing) {
            $stmt = $pdo->prepare('UPDATE game_results SET result = ?, note = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$result, $note, $existing['id']]);
            $message = 'Game result updated successfully.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO game_results (result_date, result, note) VALUES (?, ?, ?)');
            $stmt->execute([$resultDate, $note, $result]);
            $message = 'New game result saved successfully.';
        }
    }
}

$results = $pdo->query('SELECT * FROM game_results ORDER BY result_date DESC LIMIT 12')->fetchAll();
$adminName = getAdminName($pdo, $_SESSION['admin_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Game Results</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <header>
      <h1>Game Result Control</h1>
      <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="deposits.php">Deposit Requests</a>
        <a href="withdrawals.php">Withdrawals</a>
        <a href="game_results.php">Game Results</a>
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
      </nav>
    </header>

    <?php if ($message): ?>
      <div class="alert success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
      <h2>Set Result</h2>
      <form method="post">
        <label for="result_date">Round Date</label>
        <input type="date" id="result_date" name="result_date" value="<?= htmlspecialchars($_POST['result_date'] ?? date('Y-m-d')) ?>" required />

        <label for="result">Market Direction</label>
        <select id="result" name="result" required>
          <option value="UP" <?= (($_POST['result'] ?? '') === 'UP') ? 'selected' : '' ?>>UP</option>
          <option value="DOWN" <?= (($_POST['result'] ?? '') === 'DOWN') ? 'selected' : '' ?>>DOWN</option>
          <option value="pending" <?= (($_POST['result'] ?? '') === 'pending') ? 'selected' : '' ?>>Pending</option>
        </select>

        <label for="note">Note</label>
        <textarea id="note" name="note" rows="3"><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
        <button type="submit">Save Result</button>
      </form>
    </div>

    <div class="card">
      <h2>Recent Results</h2>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Result</th>
            <th>Note</th>
            <th>Updated</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($results as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['result_date']) ?></td>
              <td><?= htmlspecialchars(strtoupper($item['result'])) ?></td>
              <td><?= htmlspecialchars($item['note'] ?: '—') ?></td>
              <td><?= htmlspecialchars($item['updated_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
