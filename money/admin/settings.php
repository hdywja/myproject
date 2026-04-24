<?php
require_once __DIR__ . '/../db.php';
requireAdmin();
$pdo = getPDO();
$message = '';
$settings = getSettings($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updates = [
        'site_name' => trim($_POST['site_name'] ?? ''),
        'min_deposit' => trim($_POST['min_deposit'] ?? ''),
        'max_bet' => trim($_POST['max_bet'] ?? ''),
        'upi_id' => trim($_POST['upi_id'] ?? ''),
        'support_contact' => trim($_POST['support_contact'] ?? ''),
        'game_profit_percent' => trim($_POST['game_profit_percent'] ?? ''),
        'maintenance_mode' => trim($_POST['maintenance_mode'] ?? 'off'),
    ];

    $stmt = $pdo->prepare('UPDATE settings SET value = ? WHERE name = ?');
    foreach ($updates as $name => $value) {
        if ($name === 'maintenance_mode') {
            $value = $value === 'on' ? 'on' : 'off';
        }
        $stmt->execute([$value, $name]);
        $settings[$name] = $value;
    }
    $message = 'Settings saved successfully.';
}

$adminName = getAdminName($pdo, $_SESSION['admin_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Settings</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <header>
      <h1>Site Settings</h1>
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
      <form method="post">
        <label for="site_name">Site Name</label>
        <input id="site_name" name="site_name" type="text" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>" required />

        <label for="min_deposit">Minimum Deposit</label>
        <input id="min_deposit" name="min_deposit" type="number" min="10" value="<?= htmlspecialchars($settings['min_deposit'] ?? '100') ?>" required />

        <label for="max_bet">Maximum Bet</label>
        <input id="max_bet" name="max_bet" type="number" min="100" value="<?= htmlspecialchars($settings['max_bet'] ?? '100000') ?>" required />

        <label for="upi_id">UPI ID</label>
        <input id="upi_id" name="upi_id" type="text" value="<?= htmlspecialchars($settings['upi_id'] ?? '') ?>" required />

        <label for="support_contact">Support Contact</label>
        <input id="support_contact" name="support_contact" type="text" value="<?= htmlspecialchars($settings['support_contact'] ?? '') ?>" />

        <label for="game_profit_percent">Win Profit Percent</label>
        <input id="game_profit_percent" name="game_profit_percent" type="number" min="0" max="200" value="<?= htmlspecialchars($settings['game_profit_percent'] ?? '95') ?>" required />

        <label for="maintenance_mode">Maintenance Mode</label>
        <select id="maintenance_mode" name="maintenance_mode">
          <option value="off" <?= ($settings['maintenance_mode'] ?? 'off') === 'off' ? 'selected' : '' ?>>Off</option>
          <option value="on" <?= ($settings['maintenance_mode'] ?? 'off') === 'on' ? 'selected' : '' ?>>On</option>
        </select>

        <button type="submit">Save Settings</button>
      </form>
    </div>
  </div>
</body>
</html>
