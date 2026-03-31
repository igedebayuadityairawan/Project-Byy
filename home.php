<?php
/* ================= RESET UID ================= */
$Write="<?php $" . "UIDresult=''; " . "echo $" . "UIDresult;" . " ?>";
file_put_contents('UIDContainer.php',$Write);

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "nodemcu_rfidrc522_mysql");
if ($conn->connect_error) {
    die("Koneksi database gagal");
}

/* ================= HANDLE BUTTON ================= */
if (isset($_POST['sleep'])) {
    $conn->query("UPDATE node_control SET sleep_mode=1 WHERE id=1");
}

if (isset($_POST['wake'])) {
    $conn->query("UPDATE node_control SET sleep_mode=0 WHERE id=1");
}

/* ================= AMBIL STATUS ================= */
$result = $conn->query("SELECT sleep_mode FROM node_control WHERE id=1");
$data = $result->fetch_assoc();
$sleepMode = $data['sleep_mode'];

/* ================= 5 TAP TERAKHIR ================= */
$recentSql = "
    SELECT l.uid, l.waktu, l.sesi, u.name
    FROM log_absensi l
    LEFT JOIN table_nodemcu_rfidrc522_mysql u ON l.uid = u.id
    ORDER BY l.waktu DESC
    LIMIT 5
";
$recentResult = $conn->query($recentSql);
$recentTaps = [];
while ($row = $recentResult->fetch_assoc()) {
    $recentTaps[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="utf-8">
<title>Dashboard — Sistem Absensi ESP32 RFID</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --bg-primary: #0f172a;
    --bg-secondary: #1e293b;
    --bg-card: #1e293b;
    --bg-card-hover: #263548;
    --border: #334155;
    --text-primary: #f1f5f9;
    --text-secondary: #94a3b8;
    --text-muted: #64748b;
    --accent-blue: #3b82f6;
    --accent-blue-glow: rgba(59, 130, 246, 0.3);
    --accent-green: #22c55e;
    --accent-green-glow: rgba(34, 197, 94, 0.2);
    --accent-orange: #f97316;
    --accent-orange-glow: rgba(249, 115, 22, 0.2);
    --accent-purple: #a855f7;
    --accent-purple-glow: rgba(168, 85, 247, 0.2);
    --accent-red: #ef4444;
    --accent-red-glow: rgba(239, 68, 68, 0.2);
    --accent-yellow: #eab308;
    --gradient-blue: linear-gradient(135deg, #3b82f6, #2563eb);
    --gradient-green: linear-gradient(135deg, #22c55e, #16a34a);
    --gradient-orange: linear-gradient(135deg, #f97316, #ea580c);
    --gradient-purple: linear-gradient(135deg, #a855f7, #7c3aed);
    --gradient-dark: linear-gradient(135deg, #334155, #1e293b);
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Inter', 'Segoe UI', sans-serif;
    background: var(--bg-primary);
    color: var(--text-primary);
    min-height: 100vh;
    padding: 20px;
}

/* ===== HEADER ===== */
.page-header {
    text-align: center;
    margin-bottom: 10px;
}

.page-header h1 {
    font-size: 26px;
    font-weight: 800;
    background: linear-gradient(135deg, #3b82f6, #a855f7);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.5px;
}

.page-header .subtitle {
    color: var(--text-muted);
    font-size: 13px;
    margin-top: 4px;
}

/* ===== NAVBAR ===== */
.navbar {
    display: flex;
    justify-content: center;
    gap: 4px;
    background: var(--bg-secondary);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 6px;
    margin: 18px auto;
    width: fit-content;
}

.navbar a {
    padding: 10px 20px;
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    border-radius: 10px;
    transition: all 0.25s ease;
}

.navbar a:hover {
    color: var(--text-primary);
    background: rgba(255,255,255,0.05);
}

.navbar a.active {
    background: var(--gradient-blue);
    color: white;
    box-shadow: 0 4px 15px var(--accent-blue-glow);
}

/* ===== LIVE CLOCK ===== */
.clock-bar {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    margin: 16px auto;
    padding: 12px 24px;
    background: var(--bg-secondary);
    border: 1px solid var(--border);
    border-radius: 12px;
    width: fit-content;
}

.clock-time {
    font-size: 28px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--accent-blue);
}

.clock-date {
    font-size: 13px;
    color: var(--text-secondary);
}

.clock-sesi {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

/* ===== STATS GRID ===== */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    margin: 20px auto;
    max-width: 900px;
}

.stat-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 18px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: 14px 14px 0 0;
}

.stat-card.blue::before { background: var(--gradient-blue); }
.stat-card.green::before { background: var(--gradient-green); }
.stat-card.orange::before { background: var(--gradient-orange); }
.stat-card.purple::before { background: var(--gradient-purple); }

.stat-card:hover {
    background: var(--bg-card-hover);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}

.stat-icon {
    font-size: 22px;
    margin-bottom: 8px;
}

.stat-label {
    font-size: 12px;
    color: var(--text-muted);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    margin-top: 4px;
}

.stat-card.blue .stat-value { color: var(--accent-blue); }
.stat-card.green .stat-value { color: var(--accent-green); }
.stat-card.orange .stat-value { color: var(--accent-orange); }
.stat-card.purple .stat-value { color: var(--accent-purple); }

/* ===== MAIN GRID ===== */
.main-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    max-width: 900px;
    margin: 0 auto;
}

/* ===== CARD ===== */
.card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px;
    transition: all 0.3s ease;
}

.card:hover {
    border-color: rgba(59, 130, 246, 0.3);
}

.card-title {
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.card-title .icon {
    font-size: 18px;
}

/* ===== NODE STATUS ===== */
.node-status {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 16px;
}

.node-status.active {
    background: var(--accent-green-glow);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.node-status.sleep {
    background: var(--accent-red-glow);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.status-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    animation: pulse 2s infinite;
}

.node-status.active .status-dot { background: var(--accent-green); }
.node-status.sleep .status-dot { background: var(--accent-red); }

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}

.status-text {
    font-size: 14px;
    font-weight: 600;
}

.node-status.active .status-text { color: var(--accent-green); }
.node-status.sleep .status-text { color: var(--accent-red); }

.btn-group {
    display: flex;
    gap: 8px;
}

.btn {
    flex: 1;
    padding: 10px;
    border: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    font-family: 'Inter', sans-serif;
}

.btn-sleep {
    background: rgba(239, 68, 68, 0.15);
    color: var(--accent-red);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.btn-sleep:hover {
    background: rgba(239, 68, 68, 0.25);
    transform: translateY(-1px);
}

.btn-wake {
    background: rgba(34, 197, 94, 0.15);
    color: var(--accent-green);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.btn-wake:hover {
    background: rgba(34, 197, 94, 0.25);
    transform: translateY(-1px);
}

.node-desc {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 12px;
    line-height: 1.5;
}

/* ===== RECENT TAPS TABLE ===== */
.recent-table {
    width: 100%;
    border-collapse: collapse;
}

.recent-table th {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    font-weight: 600;
    padding: 8px;
    border-bottom: 1px solid var(--border);
    text-align: left;
}

.recent-table td {
    padding: 10px 8px;
    font-size: 13px;
    border-bottom: 1px solid rgba(51, 65, 85, 0.5);
    color: var(--text-secondary);
}

.recent-table tr:last-child td {
    border-bottom: none;
}

.recent-table tr:hover td {
    color: var(--text-primary);
}

/* ===== SESI BADGE ===== */
.badge-sesi {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.badge-pagi {
    background: rgba(234, 179, 8, 0.15);
    color: var(--accent-yellow);
    border: 1px solid rgba(234, 179, 8, 0.3);
}

.badge-siang {
    background: rgba(59, 130, 246, 0.15);
    color: var(--accent-blue);
    border: 1px solid rgba(59, 130, 246, 0.3);
}

.badge-sore {
    background: rgba(249, 115, 22, 0.15);
    color: var(--accent-orange);
    border: 1px solid rgba(249, 115, 22, 0.3);
}

.badge-malam {
    background: rgba(168, 85, 247, 0.15);
    color: var(--accent-purple);
    border: 1px solid rgba(168, 85, 247, 0.3);
}

/* ===== TOAST NOTIFICATION ===== */
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.toast {
    min-width: 340px;
    max-width: 420px;
    padding: 18px 20px;
    border-radius: 14px;
    animation: slideIn 0.4s cubic-bezier(0.22, 1, 0.36, 1);
    box-shadow: 0 20px 50px rgba(0,0,0,0.4);
    position: relative;
    overflow: hidden;
}

.toast.success {
    background: linear-gradient(135deg, #065f46, #064e3b);
    border: 1px solid rgba(34, 197, 94, 0.4);
}

.toast.error {
    background: linear-gradient(135deg, #7f1d1d, #991b1b);
    border: 1px solid rgba(239, 68, 68, 0.4);
}

.toast::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
}

.toast.success::before {
    background: linear-gradient(90deg, #22c55e, #4ade80);
}

.toast.error::before {
    background: linear-gradient(90deg, #ef4444, #f87171);
}

.toast-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.toast-icon {
    font-size: 20px;
    animation: bounceIn 0.5s ease;
}

.toast-title {
    font-size: 14px;
    font-weight: 700;
    color: white;
}

.toast-body {
    font-size: 13px;
    color: rgba(255,255,255,0.85);
    line-height: 1.5;
}

.toast-body .detail {
    display: flex;
    justify-content: space-between;
    margin-top: 4px;
}

.toast-body .detail span {
    color: rgba(255,255,255,0.6);
}

.toast-progress {
    position: absolute;
    bottom: 0;
    left: 0;
    height: 3px;
    border-radius: 0 0 14px 14px;
    animation: progressShrink 5s linear forwards;
}

.toast.success .toast-progress {
    background: var(--accent-green);
}

.toast.error .toast-progress {
    background: var(--accent-red);
}

.toast.removing {
    animation: slideOut 0.3s ease forwards;
}

@keyframes slideIn {
    from {
        transform: translateX(100%) scale(0.8);
        opacity: 0;
    }
    to {
        transform: translateX(0) scale(1);
        opacity: 1;
    }
}

@keyframes slideOut {
    to {
        transform: translateX(120%);
        opacity: 0;
    }
}

@keyframes bounceIn {
    0% { transform: scale(0); }
    50% { transform: scale(1.3); }
    100% { transform: scale(1); }
}

@keyframes progressShrink {
    from { width: 100%; }
    to { width: 0%; }
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .main-grid {
        grid-template-columns: 1fr;
    }
    .stats-grid {
        grid-template-columns: 1fr 1fr;
    }
    .toast {
        min-width: 280px;
        max-width: 320px;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .navbar {
        flex-wrap: wrap;
    }
}
</style>
</head>

<body>

<!-- PAGE HEADER -->
<div class="page-header">
    <h1>⚡ Sistem Absensi ESP32 RFID</h1>
    <div class="subtitle">Cloud Monitoring • Wireless Sensor Network</div>
</div>

<!-- NAVBAR -->
<nav class="navbar">
    <a class="active" href="home.php">🏠 Home</a>
    <a href="user data.php">📋 User Data</a>
    <a href="registration.php">📝 Registration</a>
    <a href="read tag.php">📡 Read Tag</a>
</nav>

<!-- LIVE CLOCK -->
<div class="clock-bar">
    <div>
        <div class="clock-time" id="liveClock">--:--:--</div>
        <div class="clock-date" id="liveDate">Loading...</div>
    </div>
    <span class="clock-sesi badge-sesi badge-siang" id="liveSesi">-</span>
</div>

<!-- STATS GRID -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon">📊</div>
        <div class="stat-label">Total Hari Ini</div>
        <div class="stat-value" id="statTotal">0</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">🌅</div>
        <div class="stat-label">Pagi</div>
        <div class="stat-value" id="statPagi">0</div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon">☀️</div>
        <div class="stat-label">Siang</div>
        <div class="stat-value" id="statSiang">0</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon">🌙</div>
        <div class="stat-label">Sore / Malam</div>
        <div class="stat-value" id="statSoreMalam">0</div>
    </div>
</div>

<!-- MAIN GRID -->
<div class="main-grid">

    <!-- NODE CONTROL -->
    <div class="card">
        <div class="card-title"><span class="icon">🎛️</span> Kontrol Node ESP32</div>

        <div class="node-status <?php echo $sleepMode == 1 ? 'sleep' : 'active'; ?>">
            <div class="status-dot"></div>
            <span class="status-text">
                <?php echo $sleepMode == 1 ? '💤 SLEEP MODE' : '🟢 ACTIVE'; ?>
            </span>
        </div>

        <form method="POST">
            <div class="btn-group">
                <button class="btn btn-sleep" name="sleep">💤 Sleep</button>
                <button class="btn btn-wake" name="wake">⚡ Wake Up</button>
            </div>
        </form>

        <p class="node-desc">
            Mode sleep menghemat energi ESP32. Saat sleep aktif, perangkat tidak bisa digunakan hingga diaktifkan kembali.
        </p>
    </div>

    <!-- RECENT TAPS -->
    <div class="card">
        <div class="card-title"><span class="icon">📋</span> 5 Tap Terakhir</div>

        <table class="recent-table" id="recentTable">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Sesi</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($recentTaps) > 0): ?>
                    <?php foreach ($recentTaps as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['name'] ?? 'Unknown') ?></td>
                        <td>
                            <?php
                            $sesi = $row['sesi'] ?? '-';
                            $badgeClass = 'badge-siang';
                            if ($sesi === 'Pagi') $badgeClass = 'badge-pagi';
                            elseif ($sesi === 'Sore') $badgeClass = 'badge-sore';
                            elseif ($sesi === 'Malam') $badgeClass = 'badge-malam';
                            ?>
                            <span class="badge-sesi <?= $badgeClass ?>"><?= htmlspecialchars($sesi) ?></span>
                        </td>
                        <td><?= date('H:i', strtotime($row['waktu'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center; color: var(--text-muted);">Belum ada data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toastContainer"></div>

<!-- ===== AUDIO EFFECTS ===== -->
<script>
// Web Audio API for sound effects
const AudioCtx = window.AudioContext || window.webkitAudioContext;
let audioCtx = null;

function ensureAudioCtx() {
    if (!audioCtx) audioCtx = new AudioCtx();
    return audioCtx;
}

function playBeepSuccess() {
    const ctx = ensureAudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.type = 'sine';
    gain.gain.setValueAtTime(0.3, ctx.currentTime);

    // Two-tone success beep
    osc.frequency.setValueAtTime(880, ctx.currentTime);
    osc.frequency.setValueAtTime(1100, ctx.currentTime + 0.12);
    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);

    osc.start(ctx.currentTime);
    osc.stop(ctx.currentTime + 0.3);
}

function playBeepError() {
    const ctx = ensureAudioCtx();
    
    for (let i = 0; i < 3; i++) {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        
        osc.type = 'square';
        osc.frequency.setValueAtTime(400, ctx.currentTime + i * 0.2);
        gain.gain.setValueAtTime(0.2, ctx.currentTime + i * 0.2);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + i * 0.2 + 0.15);
        
        osc.start(ctx.currentTime + i * 0.2);
        osc.stop(ctx.currentTime + i * 0.2 + 0.15);
    }
}

// Enable audio on first user interaction
document.addEventListener('click', () => ensureAudioCtx(), { once: true });
</script>

<!-- ===== LIVE CLOCK ===== -->
<script>
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    
    document.getElementById('liveClock').textContent = `${h}:${m}:${s}`;
    
    const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const months = ['Januari','Februari','Maret','April','Mei','Juni',
                    'Juli','Agustus','September','Oktober','November','Desember'];
    document.getElementById('liveDate').textContent = 
        `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
    
    const hour = now.getHours();
    let sesi, badgeClass;
    if (hour >= 6 && hour < 12) { sesi = 'Pagi'; badgeClass = 'badge-pagi'; }
    else if (hour >= 12 && hour < 15) { sesi = 'Siang'; badgeClass = 'badge-siang'; }
    else if (hour >= 15 && hour < 18) { sesi = 'Sore'; badgeClass = 'badge-sore'; }
    else { sesi = 'Malam'; badgeClass = 'badge-malam'; }
    
    const el = document.getElementById('liveSesi');
    el.textContent = `🕐 ${sesi}`;
    el.className = `clock-sesi badge-sesi ${badgeClass}`;
}
updateClock();
setInterval(updateClock, 1000);
</script>

<!-- ===== REAL-TIME NOTIFICATIONS ===== -->
<script>
let lastNotifiedUID = "";
let lastNotifiedTime = "";

function showToast(data) {
    const container = document.getElementById('toastContainer');
    
    const isSuccess = data.name && data.name !== 'Unknown';
    const type = isSuccess ? 'success' : 'error';
    const icon = isSuccess ? '✅' : '⚠️';
    const title = isSuccess ? 'Kartu Terabsensi!' : 'Kartu Tidak Terdaftar';
    
    let sesiLabel = data.sesi || '-';
    let badgeClass = 'badge-siang';
    if (sesiLabel === 'Pagi') badgeClass = 'badge-pagi';
    else if (sesiLabel === 'Sore') badgeClass = 'badge-sore';
    else if (sesiLabel === 'Malam') badgeClass = 'badge-malam';
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-header">
            <span class="toast-icon">${icon}</span>
            <span class="toast-title">${title}</span>
        </div>
        <div class="toast-body">
            <div class="detail"><span>Nama</span><strong>${data.name || 'Unknown'}</strong></div>
            <div class="detail"><span>UID</span><strong>${data.uid}</strong></div>
            <div class="detail"><span>Sesi</span><strong><span class="badge-sesi ${badgeClass}">${sesiLabel}</span></strong></div>
            <div class="detail"><span>Waktu</span><strong>${data.waktu}</strong></div>
        </div>
        <div class="toast-progress"></div>
    `;
    
    container.appendChild(toast);
    
    // Play sound
    if (isSuccess) {
        playBeepSuccess();
    } else {
        playBeepError();
    }
    
    // Auto remove after 5s
    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// Poll for new taps
setInterval(() => {
    fetch('api_last_tap.php')
        .then(res => res.json())
        .then(data => {
            if (!data.is_new) return;
            if (!data.uid) return;
            
            // Avoid duplicate notifications
            const key = data.uid + '|' + data.waktu;
            if (key === lastNotifiedUID) return;
            lastNotifiedUID = key;
            
            showToast(data);
            
            // Refresh recent taps table
            refreshRecentTaps();
        })
        .catch(() => {});
}, 2000);

function refreshRecentTaps() {
    // Simple page-less refresh of recent taps
    fetch('api_last_tap.php')
        .then(res => res.json())
        .then(() => {
            // Could do a full table refresh here, but for simplicity
            // we'll reload stats instead
            refreshStats();
        });
}

function refreshStats() {
    fetch('api_stats.php')
        .then(res => res.json())
        .then(data => {
            document.getElementById('statTotal').textContent = data.total;
            document.getElementById('statPagi').textContent = data.pagi;
            document.getElementById('statSiang').textContent = data.siang;
            document.getElementById('statSoreMalam').textContent = (data.sore + data.malam);
        })
        .catch(() => {});
}

// Initial stats load
refreshStats();
setInterval(refreshStats, 10000);
</script>

</body>
</html>
