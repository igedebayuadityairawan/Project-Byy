<?php
/**
 * Scan Kartu RFID — Real-time + Sesi + Toast Notification
 * Cloud Monitoring WSN
 */
require 'database.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Scan Kartu RFID — Sistem Absensi</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --bg-primary: #0f172a;
    --bg-secondary: #1e293b;
    --bg-card: #1e293b;
    --border: #334155;
    --text-primary: #f1f5f9;
    --text-secondary: #94a3b8;
    --text-muted: #64748b;
    --accent-blue: #3b82f6;
    --accent-blue-glow: rgba(59, 130, 246, 0.3);
    --accent-green: #22c55e;
    --accent-orange: #f97316;
    --accent-purple: #a855f7;
    --accent-yellow: #eab308;
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Inter', 'Segoe UI', sans-serif;
    background: var(--bg-primary);
    color: var(--text-primary);
    min-height: 100vh;
    padding: 20px;
}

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
}

.page-header .subtitle {
    color: var(--text-muted);
    font-size: 13px;
    margin-top: 4px;
}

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
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    box-shadow: 0 4px 15px var(--accent-blue-glow);
}

/* ===== SCAN CARD ===== */
.scan-wrapper {
    display: flex;
    justify-content: center;
    margin-top: 30px;
}

.scan-card {
    width: 440px;
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 32px;
    position: relative;
    overflow: hidden;
}

.scan-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple));
}

.scan-header {
    text-align: center;
    margin-bottom: 25px;
}

.scan-header h2 {
    font-size: 22px;
    font-weight: 700;
    color: var(--text-primary);
}

.scan-header p {
    color: var(--text-muted);
    font-size: 13px;
    margin-top: 4px;
}

/* ===== RFID ANIMATION ===== */
.rfid-animation {
    text-align: center;
    margin: 20px 0;
}

.rfid-icon {
    font-size: 60px;
    animation: rfidPulse 2s infinite;
}

@keyframes rfidPulse {
    0%, 100% { transform: scale(1); opacity: 0.7; }
    50% { transform: scale(1.1); opacity: 1; }
}

.rfid-animation.scanned .rfid-icon {
    animation: none;
    transform: scale(1);
    opacity: 1;
}

/* ===== UID BOX ===== */
.uid-box {
    background: rgba(59, 130, 246, 0.08);
    border: 2px dashed rgba(59, 130, 246, 0.3);
    border-radius: 14px;
    padding: 16px;
    text-align: center;
    font-size: 22px;
    font-weight: 700;
    letter-spacing: 2px;
    color: var(--text-muted);
    font-family: 'Courier New', monospace;
    transition: all 0.4s ease;
}

.uid-box.active {
    color: var(--accent-blue);
    border-color: var(--accent-blue);
    background: rgba(59, 130, 246, 0.12);
    box-shadow: 0 0 20px var(--accent-blue-glow);
}

/* ===== INFO ROWS ===== */
.info {
    margin-top: 24px;
    border-top: 1px solid var(--border);
    padding-top: 18px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    font-size: 14px;
    border-bottom: 1px solid rgba(51, 65, 85, 0.3);
}

.info-row:last-child { border-bottom: none; }

.info-row span { color: var(--text-muted); }
.info-row strong { color: var(--text-primary); font-weight: 600; }

/* ===== STATUS BADGE ===== */
.scan-status {
    margin-top: 22px;
    text-align: center;
}

.badge {
    display: inline-block;
    padding: 8px 18px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 600;
    background: rgba(100, 116, 139, 0.15);
    color: var(--text-muted);
    border: 1px solid rgba(100, 116, 139, 0.3);
    transition: all 0.3s ease;
}

.badge.success {
    background: rgba(34, 197, 94, 0.15);
    color: var(--accent-green);
    border-color: rgba(34, 197, 94, 0.4);
}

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

.scan-footer {
    margin-top: 18px;
    text-align: center;
    font-size: 12px;
    color: var(--text-muted);
}

/* ===== TOAST ===== */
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

.toast.success::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
.toast.error::before { background: linear-gradient(90deg, #ef4444, #f87171); }

.toast-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.toast-icon { font-size: 20px; }
.toast-title { font-size: 14px; font-weight: 700; color: white; }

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

.toast-body .detail span { color: rgba(255,255,255,0.6); }

.toast-progress {
    position: absolute;
    bottom: 0;
    left: 0;
    height: 3px;
    border-radius: 0 0 14px 14px;
    animation: progressShrink 5s linear forwards;
}

.toast.success .toast-progress { background: #22c55e; }
.toast.error .toast-progress { background: #ef4444; }

.toast.removing { animation: slideOut 0.3s ease forwards; }

@keyframes slideIn {
    from { transform: translateX(100%) scale(0.8); opacity: 0; }
    to { transform: translateX(0) scale(1); opacity: 1; }
}
@keyframes slideOut {
    to { transform: translateX(120%); opacity: 0; }
}
@keyframes progressShrink {
    from { width: 100%; }
    to { width: 0%; }
}

@media (max-width: 480px) {
    .scan-card { width: 95%; padding: 20px; }
    .navbar { flex-wrap: wrap; }
}
</style>
</head>

<body>

<div class="page-header">
    <h1>⚡ Sistem Absensi ESP32 RFID</h1>
    <div class="subtitle">Cloud Monitoring • Wireless Sensor Network</div>
</div>

<nav class="navbar">
    <a href="home.php">🏠 Home</a>
    <a href="user data.php">📋 User Data</a>
    <a href="registration.php">📝 Registration</a>
    <a class="active" href="read tag.php">📡 Read Tag</a>
</nav>

<div class="scan-wrapper">
    <div class="scan-card">
        <div class="scan-header">
            <h2>📡 Scan Kartu RFID</h2>
            <p>Cloud Monitoring Wireless Sensor Network</p>
        </div>

        <div class="rfid-animation" id="rfidAnim">
            <div class="rfid-icon">💳</div>
        </div>

        <div class="uid-box" id="uid">
            Menunggu kartu...
        </div>

        <div class="info">
            <div class="info-row">
                <span>Nama</span>
                <strong id="name">-</strong>
            </div>
            <div class="info-row">
                <span>Gender</span>
                <strong id="gender">-</strong>
            </div>
            <div class="info-row">
                <span>Email</span>
                <strong id="email">-</strong>
            </div>
            <div class="info-row">
                <span>Mobile</span>
                <strong id="mobile">-</strong>
            </div>
            <div class="info-row">
                <span>Sesi</span>
                <strong id="sesi">-</strong>
            </div>
            <div class="info-row">
                <span>Waktu</span>
                <strong id="waktu">-</strong>
            </div>
        </div>

        <div class="scan-status">
            <span class="badge" id="status">Menunggu kartu</span>
        </div>

        <div class="scan-footer">
            ESP32 RFID RC522 • Cloud Database
        </div>
    </div>
</div>

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toastContainer"></div>

<!-- ===== AUDIO ===== -->
<script>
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

document.addEventListener('click', () => ensureAudioCtx(), { once: true });
</script>

<!-- ===== REALTIME FETCH + TOAST ===== -->
<script>
let lastNotifiedKey = "";
let initialKey = null;       // tap yang sudah ada saat halaman dibuka
let initialized = false;     // flag apakah sudah ambil data awal

function getSesiBadge(sesi) {
    const map = {
        'Pagi':  'badge-pagi',
        'Siang': 'badge-siang',
        'Sore':  'badge-sore',
        'Malam': 'badge-malam'
    };
    return map[sesi] || 'badge-siang';
}

function showToast(data) {
    const container = document.getElementById('toastContainer');
    const isSuccess = data.name && data.name !== 'Unknown';
    const type = isSuccess ? 'success' : 'error';
    const icon = isSuccess ? '✅' : '⚠️';
    const title = isSuccess ? 'Kartu Terabsensi!' : 'Kartu Tidak Terdaftar';
    
    const bc = getSesiBadge(data.sesi || '-');
    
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
            <div class="detail"><span>Sesi</span><strong><span class="badge-sesi ${bc}">${data.sesi || '-'}</span></strong></div>
        </div>
        <div class="toast-progress"></div>
    `;
    container.appendChild(toast);
    
    if (isSuccess) playBeepSuccess();
    else playBeepError();
    
    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

function updateCard(data) {
    document.getElementById("uid").innerText = data.uid;
    document.getElementById("uid").classList.add("active");
    document.getElementById("name").innerText = data.name ?? "-";
    document.getElementById("gender").innerText = data.gender ?? "-";
    document.getElementById("email").innerText = data.email ?? "-";
    document.getElementById("mobile").innerText = data.mobile ?? "-";
    document.getElementById("waktu").innerText = data.waktu ?? "-";
    
    const sesi = data.sesi ?? "-";
    const bc = getSesiBadge(sesi);
    document.getElementById("sesi").innerHTML = `<span class="badge-sesi ${bc}">${sesi}</span>`;

    const status = document.getElementById("status");
    status.innerText = "✅ Kartu berhasil terbaca";
    status.classList.add("success");

    document.getElementById("rfidAnim").classList.add("scanned");
}

// Polling: hanya bereaksi pada tap BARU (setelah halaman dibuka)
setInterval(() => {
    fetch("api_last_tap.php")
        .then(res => res.json())
        .then(data => {
            if (!data.uid) return;

            const key = data.uid + '|' + data.waktu;

            // Langkah 1: Simpan tap awal saat halaman dibuka (abaikan)
            if (!initialized) {
                initialKey = key;
                initialized = true;
                return; // jangan tampilkan data lama
            }

            // Langkah 2: Hanya proses jika tap berbeda dari awal DAN is_new
            if (key === initialKey) return;
            if (key === lastNotifiedKey) return;
            if (!data.is_new) return;

            lastNotifiedKey = key;

            // Update tampilan card
            updateCard(data);

            // Toast notification + sound
            showToast(data);
        })
        .catch(() => {});
}, 1000);
</script>

</body>
</html>
