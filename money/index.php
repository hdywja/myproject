<?php
require_once __DIR__ . '/db.php';
$pdo = getPDO();
$userId = 1;
$walletBalance = getUserWallet($pdo, $userId);
$settings = getSettings($pdo);
$latestResult = $pdo->query("SELECT result_date, result, note FROM game_results WHERE result != 'pending' ORDER BY result_date DESC LIMIT 1")->fetch();
$serverDirection = $latestResult['result'] ?? 'pending';
if (!in_array($serverDirection, ['UP', 'DOWN'], true)) {
    $serverDirection = 'pending';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>desinged by developer raj</title>
  <link rel="stylesheet" href="styles.css" />
  <script>
    window.INITIAL_WALLET = <?= json_encode((float) $walletBalance) ?>;
    window.SERVER_RESULT_DIRECTION = <?= json_encode($serverDirection) ?>;
    window.SERVER_SETTINGS = <?= json_encode($settings) ?>;
  </script>
</head>
<body>
  <main class="app">
    <header class="topbar">
      <div class="hero-wallet" aria-label="Wallet balance">
        <div class="hero-wallet-main">
          <span class="hero-wallet-icon" aria-hidden="true">💼</span>
          <div class="hero-wallet-text">
            <p class="hero-wallet-label">Main Wallet</p>
            <p class="hero-wallet-amount">₹<strong id="topWalletAmount"><?= htmlspecialchars(number_format($walletBalance, 0, '.', '')) ?></strong></p>
          </div>
        </div>
        <div class="hero-wallet-actions">
          <button id="headerRechargeBtn" class="save-btn top-action-btn" type="button">Recharge</button>
          <button id="headerWithdrawalBtn" class="back-btn top-action-btn" type="button">Withdrawal</button>
        </div>
      </div>
      <h1>market open</h1>
      <div class="timer-wrap">
        <div class="timer">Time Left: <span id="timer">02:00</span></div>
        <button id="newRoundBtn" class="back-btn" type="button">New Round</button>
      </div>
    </header>

    <section class="chart-card">
      <canvas id="chart" width="900" height="420" aria-label="candlestick chart"></canvas>
    </section>

    <section class="controls">
      <button id="upBtn" class="btn up">Play UP</button>
      <button id="downBtn" class="btn down">Play DOWN</button>
    </section>
    <section class="period-card" aria-label="Period result table">
      <div class="withdraw-head">
        <h3>Period Result</h3>
        <p class="wallet">Latest admin direction: <strong><?= htmlspecialchars($serverDirection === 'pending' ? 'Pending' : $serverDirection) ?></strong></p>
      </div>
      <table class="period-table">
        <thead>
          <tr>
            <th>Period</th>
            <th>Result</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody id="periodTableBody"></tbody>
      </table>
    </section>
    <section id="tradePanel" class="trade-panel" hidden>
      <div class="bet-head">
        <p class="wallet">Place Bet</p>
        <button id="closeBetBoxBtn" type="button" class="back-btn">Close</button>
      </div>
      <p class="wallet">Wallet: <strong id="walletAmount"><?= htmlspecialchars(number_format($walletBalance, 0, '.', '')) ?></strong></p>
      <p class="wallet">Total Bets: <strong id="totalBets">0</strong></p>
      <div id="betBox" class="bet-box">
        <p class="wallet">Selected: <strong id="selectedSide">-</strong></p>
        <label for="betAmount">Bet Amount (₹5 - ₹100000)</label>
        <input id="betAmount" class="bet-input" type="number" min="5" max="100000" step="1" placeholder="Enter amount" />
        <div class="multi-row">
          <button type="button" class="multi-btn" data-multi="2">x2</button>
          <button type="button" class="multi-btn" data-multi="5">x5</button>
          <button type="button" class="multi-btn" data-multi="10">x10</button>
        </div>
        <button id="placeBetBtn" type="button" class="save-btn">Place Bet</button>
      </div>
      <p class="hint">Result payout: Win = +95% profit, Loss = -100%</p>
    </section>
    <section id="rechargePanel" class="my-panel" hidden>
      <div class="withdraw-head">
        <h3>Recharge Wallet</h3>
        <button id="closeRechargeBtn" class="back-btn" type="button">Back</button>
      </div>
      <p class="wallet">Current Wallet: ₹<strong id="rechargeWalletAmount"><?= htmlspecialchars(number_format($walletBalance, 0, '.', '')) ?></strong></p>
      <label for="rechargeAmount">Select Amount</label>
      <input id="rechargeAmount" class="bet-input" type="number" min="100" step="1" placeholder="Enter recharge amount (min ₹100)" />
      <div class="multi-row">
        <button type="button" class="multi-btn recharge-preset" data-amount="200">₹200</button>
        <button type="button" class="multi-btn recharge-preset" data-amount="500">₹500</button>
        <button type="button" class="multi-btn recharge-preset" data-amount="1000">₹1000</button>
      </div>
      <label>Payment Method</label>
      <div id="rechargeMethods" class="pay-methods">
        <button type="button" class="pay-method active" data-method="upi"><span class="pay-icon">💳</span><span>UPI</span></button>
        <button type="button" class="pay-method" data-method="phonepe"><span class="pay-icon">🟣</span><span>PhonePe</span></button>
        <button type="button" class="pay-method" data-method="paytm"><span class="pay-icon">🔵</span><span>Paytm</span></button>
        <button type="button" class="pay-method" data-method="gpay"><span class="pay-icon">🟢</span><span>GPay</span></button>
        <button type="button" class="pay-method" data-method="bank"><span class="pay-icon">🏦</span><span>Bank</span></button>
      </div>
      <div id="rechargeDetails" class="method-form">
        <p class="wallet">UPI ID: <strong>candletrade@okaxis</strong></p>
        <p class="hint">Pay to this UPI and upload proof below.</p>
      </div>
      <div class="verification-section">
        <h4>Payment Verification</h4>
        <div class="upload-area">
          <input id="screenshotInput" type="file" accept="image/*" hidden />
          <div id="uploadBox" class="upload-box">
            <span class="upload-icon">📸</span>
            <p class="upload-text">Click to upload payment screenshot</p>
            <p class="upload-hint">or drag and drop</p>
          </div>
          <div id="imagePreview" class="image-preview" hidden>
            <img id="previewImg" src="" alt="Payment screenshot" />
            <button type="button" id="removeImageBtn" class="remove-btn">✕ Remove</button>
          </div>
        </div>
        <div class="utr-input-group">
          <label for="utrNumber">UTR / Reference Number</label>
          <input id="utrNumber" type="text" class="bet-input" placeholder="Enter UTR/Transaction ID" />
          <p class="hint">Find this in your payment app transaction details</p>
        </div>
        <button id="submitVerificationBtn" type="button" class="save-btn">Submit for Verification</button>
        <p class="hint" id="verificationStatus"></p>
      </div>
    </section>

    <p id="status" class="status">Pick UP or DOWN while timer is running.</p>

    <section id="myPanel" class="my-panel" hidden>
      <h2>My Account</h2>
      <div id="myGrid" class="my-grid">
        <button id="dailySignInBtn" class="my-item" type="button"><span class="my-icon">📅</span><span>Daily Sign In</span></button>
        <button id="historyBtn" class="my-item" type="button"><span class="my-icon">🕘</span><span>History</span></button>
        <button id="promotionBtn" class="my-item" type="button"><span class="my-icon">🎯</span><span>Promotion</span></button>
        <button id="withdrawalBtn" class="my-item" type="button"><span class="my-icon">💸</span><span>Withdrawal</span></button>
        <button id="complainBtn" class="my-item" type="button"><span class="my-icon">🛟</span><span>Complain</span></button>
      </div>
      <section id="withdrawPanel" class="withdraw-panel" hidden>
        <div class="withdraw-head">
          <h3>Withdraw Funds</h3>
          <button id="backMyBtn" class="back-btn" type="button">Back</button>
        </div>
        <p class="wallet">Wallet Balance: ₹<strong id="withdrawWalletAmount"><?= htmlspecialchars(number_format($walletBalance, 0, '.', '')) ?></strong></p>
        <label for="withdrawAmount">Withdraw Amount</label>
        <input id="withdrawAmount" class="bet-input" type="number" min="100" step="1" placeholder="Enter withdrawal amount" />

        <label>Withdrawal Method</label>
        <div id="withdrawMethods" class="pay-methods withdraw-methods">
          <button type="button" class="pay-method active" data-method="bank"><span class="pay-icon">🏦</span><span>Bank</span></button>
          <button type="button" class="pay-method" data-method="usdt"><span class="pay-icon">₮</span><span>USDT</span></button>
          <button type="button" class="pay-method" data-method="upi"><span class="pay-icon">📲</span><span>UPI</span></button>
          <button type="button" class="pay-method" data-method="phonepe"><span class="pay-icon">🟣</span><span>PhonePe</span></button>
          <button type="button" class="pay-method" data-method="paytm"><span class="pay-icon">🔵</span><span>Paytm</span></button>
          <button type="button" class="pay-method" data-method="gpay"><span class="pay-icon">🟢</span><span>GPay</span></button>
        </div>
        <div id="withdrawDetails" class="method-form">
          <p class="wallet">Select a withdrawal method to see the details.</p>
        </div>
        <label for="withdrawNote">Note / Account Info</label>
        <input id="withdrawNote" class="bet-input" type="text" placeholder="Enter UPI ID / wallet address / bank details" />
        <button id="withdrawRequestBtn" type="button" class="save-btn">Submit Withdrawal Request</button>
        <p class="hint" id="withdrawStatus"></p>

        <div class="saved-wrap">
          <h4>Saved Methods</h4>
          <ul id="savedMethods" class="saved-list"></ul>
        </div>
      </section>
      <section id="historyPanel" class="history-panel" hidden>
        <div class="withdraw-head">
          <h3>Trade History</h3>
          <div class="mini-actions">
            <button id="clearHistoryBtn" class="back-btn" type="button">Clear</button>
            <button id="backHistoryBtn" class="back-btn" type="button">Back</button>
          </div>
        </div>
        <ul id="historyList" class="saved-list"></ul>
      </section>
      <section id="complainPanel" class="complain-panel" hidden>
        <div class="withdraw-head">
          <h3>Share Your Complaint</h3>
          <button id="backComplainBtn" class="back-btn" type="button">Back</button>
        </div>
        <p class="wallet">Contact us via your preferred platform:</p>
        <div class="complain-grid">
          <a href="https://wa.me/919999999999?text=Hello%20I%20have%20an%20issue" target="_blank" class="complain-item" type="button"><span class="complain-icon">💬</span><span>WhatsApp</span></a>
          <a href="https://t.me/yourbot" target="_blank" class="complain-item" type="button"><span class="complain-icon">📱</span><span>Telegram</span></a>
        </div>
        <p class="hint">Please describe your issue clearly so we can help you better.</p>
      </section>
      <section id="promotionPanel" class="promotion-panel" hidden>
        <div class="withdraw-head">
          <h3>Referral Program</h3>
          <button id="backPromotionBtn" class="back-btn" type="button">Back</button>
        </div>
        <div class="referral-stats">
          <div class="stat-card">
            <p class="stat-label">Total Referrals</p>
            <p class="stat-value" id="totalReferrals">0</p>
          </div>
          <div class="stat-card">
            <p class="stat-label">Total Earned</p>
            <p class="stat-value" id="totalReferralEarnings">Rs0</p>
          </div>
        </div>
        <div class="referral-link-box">
          <p class="wallet">Your Referral Link:</p>
          <div class="ref-link-input">
            <input id="referralLink" type="text" readonly value="" class="bet-input" />
            <button id="copyRefLinkBtn" type="button" class="save-btn">Copy</button>
          </div>
          <p class="hint">Share this link with others to earn rewards!</p>
        </div>
        <div class="reward-system">
          <h4>Rewards Structure</h4>
          <div class="reward-card">
            <span class="reward-icon">📅</span>
            <div class="reward-info">
              <p class="reward-title">Weekly Salary</p>
              <p class="reward-desc">Rs500 per 5 active referrals</p>
            </div>
          </div>
          <div class="reward-card">
            <span class="reward-icon">📆</span>
            <div class="reward-info">
              <p class="reward-title">Monthly Salary</p>
              <p class="reward-desc">Rs5000 per 20 active referrals</p>
            </div>
          </div>
          <div class="reward-card">
            <span class="reward-icon">🎁</span>
            <div class="reward-info">
              <p class="reward-title">Per Referral Bonus</p>
              <p class="reward-desc">Rs100 instant bonus per new referral</p>
            </div>
          </div>
        </div>
        <div class="referral-info">
          <h4>How it Works:</h4>
          <ul>
            <li>Share your referral link with friends</li>
            <li>They sign up and start trading using your link</li>
            <li>Earn Rs100 instantly per referral</li>
            <li>Earn weekly/monthly salary based on active referrals</li>
            <li>No limit on earning potential!</li>
          </ul>
        </div>
      </section>
    </section>
  </main>

  <nav class="bottom-nav" aria-label="Bottom navigation">
    <button id="homeTab" class="nav-item active" type="button" aria-label="Home">
      <span class="icon" aria-hidden="true">🏠</span>
      <span>Home</span>
    </button>
    <button id="tradeTab" class="nav-item" type="button" aria-label="Trade">
      <span class="icon" aria-hidden="true">📈</span>
      <span>Trade</span>
    </button>
    <button id="myTab" class="nav-item" type="button" aria-label="My">
      <span class="icon" aria-hidden="true">👤</span>
      <span>My</span>
    </button>
  </nav>

  <script src="script.js"></script>
</body>
</html>
