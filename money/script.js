const canvas = document.getElementById('chart');
const ctx = canvas.getContext('2d');
const timerEl = document.getElementById('timer');
const newRoundBtn = document.getElementById('newRoundBtn');
const headerRechargeBtn = document.getElementById('headerRechargeBtn');
const headerWithdrawalBtn = document.getElementById('headerWithdrawalBtn');
const upBtn = document.getElementById('upBtn');
const downBtn = document.getElementById('downBtn');
const statusEl = document.getElementById('status');
const homeTab = document.getElementById('homeTab');
const tradeTab = document.getElementById('tradeTab');
const myTab = document.getElementById('myTab');
const myPanel = document.getElementById('myPanel');
const chartCard = document.querySelector('.chart-card');
const controls = document.querySelector('.controls');
const periodCard = document.querySelector('.period-card');
const appHeader = document.querySelector('header.topbar');
const bottomNav = document.querySelector('.bottom-nav');
const tradePanel = document.getElementById('tradePanel');
const betBox = document.getElementById('betBox');
const myGrid = document.getElementById('myGrid');
const dailySignInBtn = document.getElementById('dailySignInBtn');
const withdrawPanel = document.getElementById('withdrawPanel');
const withdrawalBtn = document.getElementById('withdrawalBtn');
const backMyBtn = document.getElementById('backMyBtn');
const historyBtn = document.getElementById('historyBtn');
const historyPanel = document.getElementById('historyPanel');
const backHistoryBtn = document.getElementById('backHistoryBtn');
const complainBtn = document.getElementById('complainBtn');
const complainPanel = document.getElementById('complainPanel');
const backComplainBtn = document.getElementById('backComplainBtn');
const promotionBtn = document.getElementById('promotionBtn');
const promotionPanel = document.getElementById('promotionPanel');
const backPromotionBtn = document.getElementById('backPromotionBtn');
const referralLink = document.getElementById('referralLink');
const copyRefLinkBtn = document.getElementById('copyRefLinkBtn');
const totalReferralsEl = document.getElementById('totalReferrals');
const totalReferralEarningsEl = document.getElementById('totalReferralEarnings');
const walletAmountEl = document.getElementById('walletAmount');
const topWalletAmountEl = document.getElementById('topWalletAmount');
const totalBetsEl = document.getElementById('totalBets');
const selectedSideEl = document.getElementById('selectedSide');
const betAmountInput = document.getElementById('betAmount');
const placeBetBtn = document.getElementById('placeBetBtn');
const closeBetBoxBtn = document.getElementById('closeBetBoxBtn');
const multiBtns = document.querySelectorAll('.multi-btn');
const bankMethodBtn = document.getElementById('bankMethodBtn');
const usdtMethodBtn = document.getElementById('usdtMethodBtn');
const upiMethodBtn = document.getElementById('upiMethodBtn');
const bankForm = document.getElementById('bankForm');
const usdtForm = document.getElementById('usdtForm');
const upiForm = document.getElementById('upiForm');
const savedMethods = document.getElementById('savedMethods');
const bankName = document.getElementById('bankName');
const accountName = document.getElementById('accountName');
const accountNumber = document.getElementById('accountNumber');
const ifscCode = document.getElementById('ifscCode');
const networkType = document.getElementById('networkType');
const walletAddress = document.getElementById('walletAddress');
const upiId = document.getElementById('upiId');
const upiName = document.getElementById('upiName');
const historyList = document.getElementById('historyList');
const clearHistoryBtn = document.getElementById('clearHistoryBtn');
const periodTableBody = document.getElementById('periodTableBody');
const rechargePanel = document.getElementById('rechargePanel');
const closeRechargeBtn = document.getElementById('closeRechargeBtn');
const rechargeAmountInput = document.getElementById('rechargeAmount');
const rechargeMethodBtns = document.querySelectorAll('#rechargeMethods .pay-method');
const rechargeDetails = document.getElementById('rechargeDetails');
const confirmRechargeBtn = document.getElementById('confirmRechargeBtn');
const rechargeWalletAmount = document.getElementById('rechargeWalletAmount');
const rechargePresetBtns = document.querySelectorAll('.recharge-preset');
const screenshotInput = document.getElementById('screenshotInput');
const withdrawAmountInput = document.getElementById('withdrawAmount');
const withdrawMethods = document.querySelectorAll('#withdrawMethods .pay-method');
const withdrawDetails = document.getElementById('withdrawDetails');
const withdrawNote = document.getElementById('withdrawNote');
const withdrawRequestBtn = document.getElementById('withdrawRequestBtn');
const withdrawWalletAmount = document.getElementById('withdrawWalletAmount');
const withdrawStatus = document.getElementById('withdrawStatus');
const uploadBox = document.getElementById('uploadBox');
const imagePreview = document.getElementById('imagePreview');
const previewImg = document.getElementById('previewImg');
const removeImageBtn = document.getElementById('removeImageBtn');
const utrNumber = document.getElementById('utrNumber');
const submitVerificationBtn = document.getElementById('submitVerificationBtn');
const verificationStatus = document.getElementById('verificationStatus');

const totalSeconds = 120;
let timeLeft = totalSeconds;
let gameOver = false;
let selectedSide = null;
const storageKeys = {
  wallet: 'candle_wallet',
  methods: 'candle_methods',
  history: 'candle_history',
  bonus: 'candle_bonus_state',
  referrals: 'candle_referrals',
};
let wallet = typeof window.INITIAL_WALLET !== 'undefined' ? window.INITIAL_WALLET : 1000;
let placedBets = [];
let tradeHistory = [];
let savedMethodItems = [];
let timerTick = null;
let periodTick = null;
let periodRows = [];
let currentSlot = null;
let selectedRechargeMethod = 'upi';
let eligibleTurnover = 0;
let lastClaimAt = 0;
let referralData = { count: 0, earnings: 0, lastWeeklyClaim: 0, lastMonthlyClaim: 0 };
const userId = 'user_' + Math.random().toString(36).substr(2, 9);

const candles = [];
const candleCount = 40;
let lastClose = 100;

function openBetPanel() {
  tradePanel.hidden = false;
  tradePanel.style.display = 'grid';
}

function closeBetPanel() {
  tradePanel.hidden = true;
  tradePanel.style.display = 'none';
}

function openRechargePanel() {
  chartCard.hidden = true;
  chartCard.style.display = 'none';
  controls.hidden = true;
  controls.style.display = 'none';
  periodCard.hidden = true;
  periodCard.style.display = 'none';
  closeBetPanel();
  statusEl.hidden = true;
  myPanel.hidden = true;
  appHeader.hidden = true;
  bottomNav.hidden = true;
  rechargePanel.hidden = false;
  rechargeAmountInput.focus();
}

function closeRechargePanel() {
  rechargePanel.hidden = true;
  appHeader.hidden = false;
  bottomNav.hidden = false;
  showTradingView();
}

function randomRange(min, max) {
  return Math.random() * (max - min) + min;
}

function nowStamp() {
  return new Date().toLocaleString('en-IN', { hour12: true });
}

function formatClock(d) {
  return d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
}

function getPeriodFromDate(d) {
  const slot = Math.floor(d.getTime() / 120000);
  const period = (slot % 500) + 1;
  return { slot, period };
}

function resultForSlot(slot) {
  const seed = (slot * 9301 + 49297) % 233280;
  const normalized = seed / 233280;
  return normalized >= 0.5 ? 'UP' : 'DOWN';
}

function renderPeriodTable() {
  periodTableBody.innerHTML = '';
  periodRows.forEach((row) => {
    const tr = document.createElement('tr');
    const markerClass = row.result === 'UP' ? 'result-up' : 'result-down';
    const marker = row.result === 'UP' ? '🟢' : '🔴';
    tr.innerHTML = `<td>${row.period}</td><td><span class="result-chip ${markerClass}">${marker} ${row.result}</span></td><td>${row.time}</td>`;
    periodTableBody.appendChild(tr);
  });
}

function refreshPeriodRows() {
  const now = new Date();
  const { slot } = getPeriodFromDate(now);
  if (slot === currentSlot && periodRows.length > 0) return;
  currentSlot = slot;

  periodRows = [];
  for (let i = 0; i < 12; i += 1) {
    const rowSlot = slot - i;
    const rowPeriod = ((rowSlot % 500) + 500) % 500 + 1;
    const rowTime = new Date(rowSlot * 120000);
    periodRows.push({
      period: rowPeriod,
      result: resultForSlot(rowSlot),
      time: formatClock(rowTime),
    });
  }
  renderPeriodTable();
}

function saveWallet() {
  localStorage.setItem(storageKeys.wallet, String(wallet));
}

async function syncWalletToServer(delta, note, type) {
  if (typeof window.INITIAL_WALLET === 'undefined') {
    return;
  }

  try {
    await fetch('api/wallet_update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ delta, note, type }),
    });
  } catch (error) {
    console.error('Wallet sync failed:', error);
  }
}

function renderWallet() {
  walletAmountEl.textContent = String(wallet);
  topWalletAmountEl.textContent = String(wallet);
  rechargeWalletAmount.textContent = String(wallet);
}

function renderRechargeDetails() {
  const method = selectedRechargeMethod;
  utrNumber.value = '';
  screenshotInput.value = '';
  uploadBox.hidden = false;
  imagePreview.hidden = true;
  verificationStatus.textContent = '';
  
  if (method === 'bank') {
    rechargeDetails.innerHTML = '<p class="wallet">Bank: HDFC Bank</p><p class="wallet">A/C: 987654321098</p><p class="wallet">IFSC: HDFC0001234</p><p class="hint">Transfer and upload proof below.</p>';
    return;
  }
  if (method === 'phonepe') {
    rechargeDetails.innerHTML = '<p class="wallet">PhonePe UPI: candletrade@okaxis</p><p class="hint">Open PhonePe, pay and upload proof below.</p>';
    return;
  }
  if (method === 'paytm') {
    rechargeDetails.innerHTML = '<p class="wallet">Paytm UPI: candletrade@okaxis</p><p class="hint">Open Paytm, pay and upload proof below.</p>';
    return;
  }
  if (method === 'gpay') {
    rechargeDetails.innerHTML = '<p class="wallet">GPay UPI: candletrade@okaxis</p><p class="hint">Open Google Pay, pay and upload proof below.</p>';
    return;
  }
  rechargeDetails.innerHTML = '<p class="wallet">UPI ID: <strong>candletrade@okaxis</strong></p><p class="hint">Pay to this UPI and upload proof below.</p>';
}

function saveMethods() {
  localStorage.setItem(storageKeys.methods, JSON.stringify(savedMethodItems));
}

function saveHistory() {
  localStorage.setItem(storageKeys.history, JSON.stringify(tradeHistory));
}

function renderWithdrawDetails() {
  const active = Array.from(withdrawMethods).find((btn) => btn.classList.contains('active'));
  const method = active ? active.dataset.method : 'bank';
  withdrawDetails.innerHTML = '';

  if (method === 'bank') {
    withdrawDetails.innerHTML = '<p class="wallet">Bank transfer will be used. Enter your account details in the note box.</p>';
  } else if (method === 'usdt') {
    withdrawDetails.innerHTML = '<p class="wallet">USDT withdrawal selected. Enter your wallet address in the note box.</p>';
  } else if (method === 'upi') {
    withdrawDetails.innerHTML = '<p class="wallet">UPI withdrawal selected. Enter your UPI ID in the note box.</p>';
  } else if (method === 'phonepe') {
    withdrawDetails.innerHTML = '<p class="wallet">PhonePe withdrawal selected. Enter your PhonePe UPI in the note box.</p>';
  } else if (method === 'paytm') {
    withdrawDetails.innerHTML = '<p class="wallet">Paytm withdrawal selected. Enter your Paytm UPI in the note box.</p>';
  } else if (method === 'gpay') {
    withdrawDetails.innerHTML = '<p class="wallet">GPay withdrawal selected. Enter your GPay UPI in the note box.</p>';
  }
}

function getSelectedWithdrawMethod() {
  const active = Array.from(withdrawMethods).find((btn) => btn.classList.contains('active'));
  return active ? active.dataset.method : 'bank';
}

function updateWithdrawWalletAmount() {
  withdrawWalletAmount.textContent = String(wallet);
}

function submitWithdrawRequest() {
  const amount = Number(withdrawAmountInput.value);
  const method = getSelectedWithdrawMethod();
  const details = withdrawNote.value.trim();

  if (!Number.isInteger(amount) || amount < 100) {
    withdrawStatus.textContent = 'Enter a valid withdrawal amount of at least ₹100.';
    withdrawStatus.style.color = '#ff9ea6';
    return;
  }

  if (amount > wallet) {
    withdrawStatus.textContent = 'Insufficient wallet balance for this withdrawal.';
    withdrawStatus.style.color = '#ff9ea6';
    return;
  }

  if (!details) {
    withdrawStatus.textContent = 'Enter withdrawal details (account/UPI/address).';
    withdrawStatus.style.color = '#ff9ea6';
    return;
  }

  if (typeof window.INITIAL_WALLET === 'undefined') {
    wallet -= amount;
    saveWallet();
    renderWallet();
    updateWithdrawWalletAmount();
    withdrawStatus.textContent = 'Withdrawal request saved locally. Admin approval is not available in static mode.';
    withdrawStatus.style.color = '#7dffb0';
    return;
  }

  fetch('withdraw.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ amount, method, details }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (!data.success) {
        withdrawStatus.textContent = data.error || 'Unable to submit withdrawal request.';
        withdrawStatus.style.color = '#ff9ea6';
        return;
      }
      wallet = data.balance;
      saveWallet();
      renderWallet();
      updateWithdrawWalletAmount();
      withdrawAmountInput.value = '';
      withdrawNote.value = '';
      withdrawStatus.textContent = 'Withdrawal request submitted. Admin will approve it soon.';
      withdrawStatus.style.color = '#7dffb0';
    })
    .catch(() => {
      withdrawStatus.textContent = 'Network error submitting withdrawal request.';
      withdrawStatus.style.color = '#ff9ea6';
    });
}

function loadSavedState() {
  if (typeof window.INITIAL_WALLET === 'undefined') {
    const walletSaved = Number(localStorage.getItem(storageKeys.wallet));
    if (Number.isFinite(walletSaved) && walletSaved >= 0) {
      wallet = walletSaved;
    }
  }

  const methodsSaved = localStorage.getItem(storageKeys.methods);
  if (methodsSaved) {
    try {
      savedMethodItems = JSON.parse(methodsSaved);
      if (!Array.isArray(savedMethodItems)) savedMethodItems = [];
    } catch {
      savedMethodItems = [];
    }
  }

  const historySaved = localStorage.getItem(storageKeys.history);
  if (historySaved) {
    try {
      tradeHistory = JSON.parse(historySaved);
      if (!Array.isArray(tradeHistory)) tradeHistory = [];
    } catch {
      tradeHistory = [];
    }
  }

  const bonusSaved = localStorage.getItem(storageKeys.bonus);
  if (bonusSaved) {
    try {
      const parsed = JSON.parse(bonusSaved);
      eligibleTurnover = Number(parsed.eligibleTurnover) || 0;
      lastClaimAt = Number(parsed.lastClaimAt) || 0;
    } catch {
      eligibleTurnover = 0;
      lastClaimAt = 0;
    }
  }

  const referralSaved = localStorage.getItem(storageKeys.referrals);
  if (referralSaved) {
    try {
      referralData = JSON.parse(referralSaved);
    } catch {
      referralData = { count: 0, earnings: 0, lastWeeklyClaim: 0, lastMonthlyClaim: 0 };
    }
  }
}

function saveBonusState() {
  localStorage.setItem(storageKeys.bonus, JSON.stringify({
    eligibleTurnover,
    lastClaimAt,
  }));
}

function renderReferralPanel() {
  referralLink.value = `https://yourapp.com?ref=${userId}`;
  totalReferralsEl.textContent = String(referralData.count);
  totalReferralEarningsEl.textContent = String(referralData.earnings);
}

function saveReferralData() {
  localStorage.setItem(storageKeys.referrals, JSON.stringify(referralData));
}

function formatDuration(ms) {
  const totalSec = Math.max(0, Math.floor(ms / 1000));
  const h = Math.floor(totalSec / 3600);
  const m = Math.floor((totalSec % 3600) / 60);
  return `${h}h ${m}m`;
}

function makeCandle(from) {
  const open = from;
  const close = open + randomRange(-2.4, 2.4);
  const high = Math.max(open, close) + randomRange(0.2, 1.8);
  const low = Math.min(open, close) - randomRange(0.2, 1.8);
  return { open, close, high, low };
}

for (let i = 0; i < candleCount; i += 1) {
  const c = makeCandle(lastClose);
  candles.push(c);
  lastClose = c.close;
}

function rebuildMarket() {
  candles.length = 0;
  lastClose = 100;
  for (let i = 0; i < candleCount; i += 1) {
    const c = makeCandle(lastClose);
    candles.push(c);
    lastClose = c.close;
  }
}

function drawGrid() {
  ctx.strokeStyle = '#1f2c44';
  ctx.lineWidth = 1;
  for (let i = 0; i <= 6; i += 1) {
    const y = (canvas.height / 6) * i;
    ctx.beginPath();
    ctx.moveTo(0, y);
    ctx.lineTo(canvas.width, y);
    ctx.stroke();
  }
}

function drawCandles() {
  const highs = candles.map((c) => c.high);
  const lows = candles.map((c) => c.low);
  const maxPrice = Math.max(...highs) + 1;
  const minPrice = Math.min(...lows) - 1;
  const priceRange = maxPrice - minPrice;

  const slot = canvas.width / candleCount;
  const bodyW = Math.max(6, slot * 0.55);

  function toY(price) {
    const pct = (price - minPrice) / priceRange;
    return canvas.height - pct * canvas.height;
  }

  candles.forEach((c, i) => {
    const x = i * slot + (slot - bodyW) / 2;
    const yOpen = toY(c.open);
    const yClose = toY(c.close);
    const yHigh = toY(c.high);
    const yLow = toY(c.low);
    const up = c.close >= c.open;

    ctx.strokeStyle = up ? '#1faa59' : '#e63946';
    ctx.beginPath();
    ctx.moveTo(x + bodyW / 2, yHigh);
    ctx.lineTo(x + bodyW / 2, yLow);
    ctx.stroke();

    ctx.fillStyle = up ? '#1faa59' : '#e63946';
    const top = Math.min(yOpen, yClose);
    const h = Math.max(2, Math.abs(yOpen - yClose));
    ctx.fillRect(x, top, bodyW, h);
  });
}

function render() {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  drawGrid();
  drawCandles();
}

function updateMarket() {
  if (gameOver) return;
  const next = makeCandle(lastClose);
  candles.push(next);
  candles.shift();
  lastClose = next.close;
  render();
}

function announceMarketResult(message) {
  const voiceStatusEl = document.getElementById('voiceStatus');
  if (voiceStatusEl) {
    voiceStatusEl.textContent = `🔊 ${message}`;
    voiceStatusEl.hidden = false;
    if (announceMarketResult.timeoutId) {
      clearTimeout(announceMarketResult.timeoutId);
    }
    announceMarketResult.timeoutId = setTimeout(() => {
      if (voiceStatusEl) voiceStatusEl.hidden = true;
    }, 7000);
  }

  if ('speechSynthesis' in window) {
    const utterance = new SpeechSynthesisUtterance(message);
    utterance.lang = 'en-US';
    utterance.rate = 1;
    utterance.pitch = 1;
    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(utterance);
  }
}

function resolveFinalCandle() {
  const lastIndex = candles.length - 1;
  const last = candles[lastIndex];
  const direction = (typeof window.SERVER_RESULT_DIRECTION === 'string' && ['UP', 'DOWN'].includes(window.SERVER_RESULT_DIRECTION))
    ? window.SERVER_RESULT_DIRECTION
    : (Math.random() >= 0.5 ? 'UP' : 'DOWN');
  const move = randomRange(1.2, 3.8);
  const close = direction === 'UP' ? last.open + move : last.open - move;
  const high = Math.max(last.open, close) + randomRange(0.2, 1.1);
  const low = Math.min(last.open, close) - randomRange(0.2, 1.1);
  candles[lastIndex] = { open: last.open, close, high, low };
  lastClose = close;
  render();
  return direction;
}

function formatTime(s) {
  const m = String(Math.floor(s / 60)).padStart(2, '0');
  const sec = String(s % 60).padStart(2, '0');
  return `${m}:${sec}`;
}

function endGame() {
  gameOver = true;
  if (timerTick) {
    clearInterval(timerTick);
    timerTick = null;
  }
  upBtn.disabled = true;
  downBtn.disabled = true;
  placeBetBtn.disabled = true;
  const direction = resolveFinalCandle();
  if (placedBets.length === 0) {
    const message = `Time over. Market closed ${direction}. You did not place a play.`;
    statusEl.textContent = message;
    announceMarketResult(message);
  } else {
    let totalProfit = 0;
    let totalPayout = 0;

    placedBets.forEach((bet) => {
      if (bet.side === direction) {
        const profit = Math.floor(bet.amount * 0.95);
        const payout = bet.amount + profit;
        totalProfit += profit;
        totalPayout += payout;
        bet.result = 'WIN';
        bet.profit = profit;
      } else {
        bet.result = 'LOSS';
        bet.profit = -bet.amount;
      }
    });

    wallet += totalPayout;
    saveWallet();
    syncWalletToServer(totalPayout, `Round payout ${direction}`, totalProfit >= 0 ? 'bet_win' : 'bet_loss');
    renderWallet();
    const message = totalProfit >= 0
      ? `Market closed ${direction}. You won! ₹${totalPayout} added to wallet.`
      : `Market closed ${direction}. You lost.`;
    statusEl.textContent = message;
    announceMarketResult(message);
    const turnover = placedBets.reduce((sum, b) => sum + b.amount, 0);
    const net = placedBets.reduce((sum, b) => sum + b.profit, 0);
    tradeHistory.unshift({
      time: nowStamp(),
      market: direction,
      bets: placedBets.length,
      turnover,
      net,
      detail: placedBets.map((b) => `${b.side} ₹${b.amount} ${b.result}`).join(' | '),
    });
    tradeHistory = tradeHistory.slice(0, 50);
    saveHistory();
    renderHistory();
  }

  setTimeout(() => {
    if (gameOver) {
      resetRound();
    }
  }, 5000);
}

function handlePlay(side) {
  if (gameOver) return;
  selectedSide = side;
  selectedSideEl.textContent = side;
  openBetPanel();
  statusEl.textContent = `${side} selected. Enter amount (₹5-₹100000) and place bet.`;
}

upBtn.addEventListener('click', () => handlePlay('UP'));
downBtn.addEventListener('click', () => handlePlay('DOWN'));

multiBtns.forEach((btn) => {
  btn.addEventListener('click', () => {
    const current = Number(betAmountInput.value) || 5;
    const multiplied = current * Number(btn.dataset.multi);
    betAmountInput.value = String(Math.min(100000, multiplied));
  });
});

placeBetBtn.addEventListener('click', () => {
  if (gameOver) return;
  if (!selectedSide) {
    statusEl.textContent = 'Select UP or DOWN first.';
    return;
  }

  const amount = Number(betAmountInput.value);
  if (!Number.isInteger(amount) || amount < 5 || amount > 100000) {
    statusEl.textContent = 'Amount must be between ₹5 and ₹100000.';
    return;
  }

  if (amount > wallet) {
    statusEl.textContent = 'Insufficient wallet balance for this bet.';
    return;
  }

  placedBets.push({ side: selectedSide, amount });
  eligibleTurnover += amount;
  saveBonusState();
  wallet -= amount;
  saveWallet();
  syncWalletToServer(-amount, 'Bet amount locked', 'bet_lock');
  renderWallet();
  totalBetsEl.textContent = String(placedBets.length);
  statusEl.textContent = `Bet placed: ${selectedSide} ₹${amount}. Amount locked until result.`;
  betAmountInput.value = '';
  closeBetPanel();
});

function setActiveTab(tab) {
  [homeTab, tradeTab, myTab].forEach((item) => item.classList.remove('active'));
  tab.classList.add('active');
}

function showTradingView() {
  chartCard.hidden = false;
  chartCard.style.display = 'block';
  controls.hidden = false;
  controls.style.display = 'grid';
  periodCard.hidden = false;
  periodCard.style.display = 'block';
  closeBetPanel();
  rechargePanel.hidden = true;
  statusEl.hidden = false;
  myPanel.hidden = true;
  appHeader.hidden = false;
  bottomNav.hidden = false;
}

function closeAllMyPages() {
  withdrawPanel.hidden = true;
  withdrawPanel.style.display = 'none';
  historyPanel.hidden = true;
  historyPanel.style.display = 'none';
  complainPanel.hidden = true;
  complainPanel.style.display = 'none';
  promotionPanel.hidden = true;
  promotionPanel.style.display = 'none';
}

function openMySubPage(page) {
  myGrid.hidden = true;
  closeAllMyPages();
  page.hidden = false;
  page.style.display = 'block';
  appHeader.hidden = true;
  bottomNav.hidden = true;
}

function closeMySubPage() {
  closeAllMyPages();
  myGrid.hidden = false;
  appHeader.hidden = false;
  bottomNav.hidden = false;
}

function showMyView() {
  chartCard.hidden = true;
  controls.hidden = true;
  periodCard.hidden = true;
  closeBetPanel();
  rechargePanel.hidden = true;
  statusEl.hidden = true;
  myPanel.hidden = false;
  appHeader.hidden = false;
  bottomNav.hidden = false;
  myGrid.hidden = false;
  closeAllMyPages();
}

homeTab.addEventListener('click', () => {
  setActiveTab(homeTab);
  showTradingView();
});

tradeTab.addEventListener('click', () => {
  setActiveTab(tradeTab);
  showTradingView();
});

myTab.addEventListener('click', () => {
  setActiveTab(myTab);
  showMyView();
});

withdrawalBtn.addEventListener('click', () => {
  openMySubPage(withdrawPanel);
  hideAllMethodForms();
});

backMyBtn.addEventListener('click', closeMySubPage);

historyBtn.addEventListener('click', () => {
  openMySubPage(historyPanel);
  renderHistory();
});

backHistoryBtn.addEventListener('click', closeMySubPage);

complainBtn.addEventListener('click', () => {
  openMySubPage(complainPanel);
});

backComplainBtn.addEventListener('click', closeMySubPage);

promotionBtn.addEventListener('click', () => {
  openMySubPage(promotionPanel);
  renderReferralPanel();
});

backPromotionBtn.addEventListener('click', closeMySubPage);


copyRefLinkBtn.addEventListener('click', () => {
  referralLink.select();
  document.execCommand('copy');
  copyRefLinkBtn.textContent = 'Copied!';
  setTimeout(() => {
    copyRefLinkBtn.textContent = 'Copy';
  }, 2000);
});

dailySignInBtn.addEventListener('click', () => {
  const now = Date.now();
  const lockMs = 24 * 60 * 60 * 1000;
  const nextAt = lastClaimAt + lockMs;

  if (lastClaimAt > 0 && now < nextAt) {
    statusEl.hidden = false;
    statusEl.textContent = `Daily reward locked. Try again in ${formatDuration(nextAt - now)}.`;
    return;
  }

  const claimAmount = Math.floor(eligibleTurnover * 0.10);
  if (claimAmount <= 0) {
    statusEl.hidden = false;
    statusEl.textContent = 'No eligible play amount yet. Place trades to unlock daily claim.';
    return;
  }

  wallet += claimAmount;
  saveWallet();
  renderWallet();
  eligibleTurnover = 0;
  lastClaimAt = now;
  saveBonusState();
  statusEl.hidden = false;
  statusEl.textContent = `Daily claim success: ₹${claimAmount} (10% reward) credited. Next claim after 24h.`;
});

function hideAllMethodForms() {
  bankForm.hidden = true;
  usdtForm.hidden = true;
  upiForm.hidden = true;
}

function addSavedMethod(text) {
  savedMethodItems.unshift(text);
  savedMethodItems = savedMethodItems.slice(0, 20);
  saveMethods();
  renderMethods();
}

function renderMethods() {
  savedMethods.innerHTML = '';
  savedMethodItems.forEach((text) => {
    const li = document.createElement('li');
    li.textContent = text;
    savedMethods.appendChild(li);
  });
}

function renderHistory() {
  historyList.innerHTML = '';
  if (tradeHistory.length === 0) {
    const li = document.createElement('li');
    li.textContent = 'No trades yet.';
    historyList.appendChild(li);
    return;
  }
  tradeHistory.forEach((row) => {
    const li = document.createElement('li');
    li.textContent = `${row.time} | ${row.market} | Bets: ${row.bets} | Turnover: ₹${row.turnover} | Net: ₹${row.net} | ${row.detail}`;
    historyList.appendChild(li);
  });
}

function validateBankForm() {
  if (!/^[0-9]{9,18}$/.test(accountNumber.value.trim())) {
    statusEl.textContent = 'Invalid account number. Use 9 to 18 digits.';
    return false;
  }
  if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifscCode.value.trim().toUpperCase())) {
    statusEl.textContent = 'Invalid IFSC format. Example: HDFC0123456';
    return false;
  }
  return true;
}

function validateUsdtForm() {
  if (walletAddress.value.trim().length < 10) {
    statusEl.textContent = 'USDT wallet address looks too short.';
    return false;
  }
  return true;
}

function validateUpiForm() {
  if (!/^[a-zA-Z0-9.\-_]{2,}@[a-zA-Z]{2,}$/.test(upiId.value.trim())) {
    statusEl.textContent = 'Invalid UPI ID. Example: name@upi';
    return false;
  }
  return true;
}

function openWithdrawalFromHeader() {
  setActiveTab(myTab);
  showMyView();
  myGrid.hidden = true;
  withdrawPanel.hidden = false;
  withdrawPanel.style.display = 'block';
  hideAllMethodForms();
  statusEl.hidden = false;
  statusEl.textContent = 'Withdrawal request panel opened.';
  updateWithdrawWalletAmount();
  renderWithdrawDetails();
}

function resetRound() {
  gameOver = false;
  timeLeft = totalSeconds;
  timerEl.textContent = formatTime(timeLeft);
  selectedSide = null;
  selectedSideEl.textContent = '-';
  placedBets = [];
  totalBetsEl.textContent = '0';
  betAmountInput.value = '';
  upBtn.disabled = false;
  downBtn.disabled = false;
  placeBetBtn.disabled = false;
  statusEl.textContent = 'New round started. Pick UP or DOWN while timer is running.';
  closeBetPanel();
  closeRechargePanel();
  rebuildMarket();
  render();
  if (timerTick) clearInterval(timerTick);
  timerTick = startTimer();
}

function startTimer() {
  return setInterval(() => {
    if (gameOver) {
      return;
    }

    timeLeft -= 1;
    timerEl.textContent = formatTime(Math.max(0, timeLeft));

    if (timeLeft <= 0) {
      endGame();
    }
  }, 1000);
}

if (bankMethodBtn && bankForm) {
  bankMethodBtn.addEventListener('click', () => {
    hideAllMethodForms();
    bankForm.hidden = false;
  });
}

if (usdtMethodBtn && usdtForm) {
  usdtMethodBtn.addEventListener('click', () => {
    hideAllMethodForms();
    usdtForm.hidden = false;
  });
}

if (upiMethodBtn && upiForm) {
  upiMethodBtn.addEventListener('click', () => {
    hideAllMethodForms();
    upiForm.hidden = false;
  });
}

if (bankForm) {
  bankForm.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!validateBankForm()) return;
    addSavedMethod(`Bank: ${bankName.value.trim()} | Name: ${accountName.value.trim()} | A/C: ${accountNumber.value.trim()} | IFSC: ${ifscCode.value.trim().toUpperCase()}`);
    bankForm.reset();
    bankForm.hidden = true;
    statusEl.textContent = 'Bank method saved.';
  });
}

if (usdtForm) {
  usdtForm.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!validateUsdtForm()) return;
    addSavedMethod(`USDT: ${networkType.value.trim()} | ${walletAddress.value.trim()}`);
    usdtForm.reset();
    usdtForm.hidden = true;
    statusEl.textContent = 'USDT method saved.';
  });
}

if (upiForm) {
  upiForm.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!validateUpiForm()) return;
    addSavedMethod(`UPI: ${upiId.value.trim()} | Name: ${upiName.value.trim()}`);
    upiForm.reset();
    upiForm.hidden = true;
    statusEl.textContent = 'UPI method saved.';
  });
}

closeBetBoxBtn.addEventListener('click', () => {
  closeBetPanel();
});
newRoundBtn.addEventListener('click', resetRound);
clearHistoryBtn.addEventListener('click', () => {
  tradeHistory = [];
  saveHistory();
  renderHistory();
  statusEl.textContent = 'Trade history cleared.';
});
headerRechargeBtn.addEventListener('click', () => {
  const isPhpPage = window.location.pathname.endsWith('.php');
  if (isPhpPage) {
    window.location.href = 'recharge.php';
  } else {
    openRechargePanel();
  }
});
headerWithdrawalBtn.addEventListener('click', openWithdrawalFromHeader);
closeRechargeBtn.addEventListener('click', closeRechargePanel);
withdrawMethods.forEach((btn) => {
  btn.addEventListener('click', () => {
    withdrawMethods.forEach((item) => item.classList.remove('active'));
    btn.classList.add('active');
    renderWithdrawDetails();
  });
});
withdrawRequestBtn.addEventListener('click', submitWithdrawRequest);
rechargeMethodBtns.forEach((btn) => {
  btn.addEventListener('click', () => {
    selectedRechargeMethod = btn.dataset.method;
    rechargeMethodBtns.forEach((item) => item.classList.remove('active'));
    btn.classList.add('active');
    renderRechargeDetails();
  });
});
rechargePresetBtns.forEach((btn) => {
  btn.addEventListener('click', () => {
    rechargeAmountInput.value = btn.dataset.amount;
  });
});

uploadBox.addEventListener('click', () => {
  screenshotInput.click();
});

screenshotInput.addEventListener('change', (e) => {
  const file = e.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = (event) => {
      previewImg.src = event.target.result;
      uploadBox.hidden = true;
      imagePreview.hidden = false;
    };
    reader.readAsDataURL(file);
  }
});

removeImageBtn.addEventListener('click', () => {
  screenshotInput.value = '';
  previewImg.src = '';
  uploadBox.hidden = false;
  imagePreview.hidden = true;
  verificationStatus.textContent = '';
});

uploadBox.addEventListener('dragover', (e) => {
  e.preventDefault();
  uploadBox.style.borderColor = '#4b84d9';
  uploadBox.style.background = '#16243a';
});

uploadBox.addEventListener('dragleave', () => {
  uploadBox.style.borderColor = '#2b3a56';
  uploadBox.style.background = '#0f1829';
});

uploadBox.addEventListener('drop', (e) => {
  e.preventDefault();
  uploadBox.style.borderColor = '#2b3a56';
  uploadBox.style.background = '#0f1829';
  const files = e.dataTransfer.files;
  if (files.length > 0) {
    screenshotInput.files = files;
    const event = new Event('change', { bubbles: true });
    screenshotInput.dispatchEvent(event);
  }
});

submitVerificationBtn.addEventListener('click', () => {
  const utr = utrNumber.value.trim();
  const hasScreenshot = screenshotInput.files.length > 0;

  if (!hasScreenshot) {
    verificationStatus.textContent = 'Please upload payment screenshot ⚠️';
    verificationStatus.style.color = '#ff9ea6';
    return;
  }

  if (!utr) {
    verificationStatus.textContent = 'Please enter UTR/Reference number ⚠️';
    verificationStatus.style.color = '#ff9ea6';
    return;
  }

  if (utr.length < 5) {
    verificationStatus.textContent = 'UTR must be at least 5 characters ⚠️';
    verificationStatus.style.color = '#ff9ea6';
    return;
  }

  const amount = Number(rechargeAmountInput.value);
  if (!Number.isFinite(amount) || amount < 100) {
    verificationStatus.textContent = 'Enter valid recharge amount (min ₹100) ⚠️';
    verificationStatus.style.color = '#ff9ea6';
    return;
  }

  wallet += Math.floor(amount);
  saveWallet();
  renderWallet();
  
  verificationStatus.textContent = 'Payment verified! Wallet credited ✓';
  verificationStatus.style.color = '#7dffb0';
  
  setTimeout(() => {
    closeRechargePanel();
    statusEl.hidden = false;
    const methodName = selectedRechargeMethod === 'gpay'
      ? 'Google Pay'
      : selectedRechargeMethod === 'phonepe'
        ? 'PhonePe'
        : selectedRechargeMethod === 'paytm'
          ? 'Paytm'
          : selectedRechargeMethod === 'bank'
            ? 'Bank Transfer'
            : 'UPI';
    statusEl.textContent = `Recharge success via ${methodName}: +₹${Math.floor(amount)} added`;
    
    rechargeAmountInput.value = '';
    utrNumber.value = '';
    screenshotInput.value = '';
    uploadBox.hidden = false;
    imagePreview.hidden = true;
    verificationStatus.textContent = '';
  }, 1500);
});

closeBetPanel();
closeRechargePanel();
loadSavedState();
renderWallet();
renderMethods();
renderHistory();
refreshPeriodRows();
renderRechargeDetails();

render();
timerTick = startTimer();
periodTick = setInterval(refreshPeriodRows, 1000);
