<?php
/**
 * User Registration Module
 * Wireless Sensor Network (WSN)
 * ESP32 RFID RC522
 */

require 'database.php';

$message = "";
$messageType = "";

if (isset($_POST['submit'])) {

    // ===== AMBIL DATA FORM =====
    $uid    = trim($_POST['uid'] ?? '');
    $name   = trim($_POST['name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    // ===== VALIDASI DASAR =====
    if ($uid === "" || $name === "" || $gender === "" || $email === "" || $mobile === "") {
        $message = "❌ Semua data wajib diisi";
        $messageType = "error";
    } elseif (!preg_match('/^[0-9A-F]{8}$/', $uid)) {
        $message = "❌ UID RFID tidak valid";
        $messageType = "error";
    } else {

        try {
            $pdo = Database::connect();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // ===== NAMA TABEL SESUAI DATABASE =====
            $table = "table_nodemcu_rfidrc522_mysql";

            // ===== CEK UID SUDAH TERDAFTAR =====
            $cek = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE id = ?");
            $cek->execute([$uid]);

            if ($cek->fetchColumn() > 0) {
                $message = "❌ UID RFID sudah terdaftar";
                $messageType = "error";
            } else {

                // ===== SIMPAN DATA USER =====
                $sql = "INSERT INTO $table (id, name, gender, email, mobile)
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$uid, $name, $gender, $email, $mobile]);

                $message = "✅ Data user berhasil disimpan";
                $messageType = "success";
            }

            Database::disconnect();

        } catch (PDOException $e) {
            $message = "❌ Error Database: " . $e->getMessage();
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrasi User — Sistem Absensi ESP32 RFID</title>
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
    --accent-red: #ef4444;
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

.container {
    width: 480px;
    background: var(--bg-card);
    border: 1px solid var(--border);
    margin: 30px auto;
    padding: 30px;
    border-radius: 18px;
    position: relative;
    overflow: hidden;
}

.container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--accent-blue), #a855f7);
}

.container h2 {
    text-align: center;
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 24px;
}

label {
    margin-top: 14px;
    display: block;
    font-weight: 600;
    font-size: 13px;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

input, select {
    width: 100%;
    padding: 11px 14px;
    margin-top: 6px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--bg-primary);
    color: var(--text-primary);
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: all 0.25s ease;
}

input:focus, select:focus {
    outline: none;
    border-color: var(--accent-blue);
    box-shadow: 0 0 0 3px var(--accent-blue-glow);
}

input[readonly] {
    background: rgba(59, 130, 246, 0.08);
    color: var(--accent-blue);
    font-family: 'Courier New', monospace;
    font-weight: 600;
    letter-spacing: 1px;
    cursor: not-allowed;
}

select {
    cursor: pointer;
}

select option {
    background: var(--bg-primary);
    color: var(--text-primary);
}

button {
    width: 100%;
    margin-top: 24px;
    padding: 13px;
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: all 0.25s ease;
    box-shadow: 0 4px 15px var(--accent-blue-glow);
}

button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px var(--accent-blue-glow);
}

button:active {
    transform: translateY(0);
}

.message {
    margin-top: 16px;
    text-align: center;
    font-weight: 600;
    font-size: 14px;
    padding: 12px;
    border-radius: 10px;
}

.message.success {
    color: var(--accent-green);
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.message.error {
    color: var(--accent-red);
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.uid-hint {
    font-size: 11px;
    color: var(--text-muted);
    margin-top: 4px;
    font-style: italic;
}

@media (max-width: 520px) {
    .container { width: 95%; padding: 20px; }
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
    <a class="active" href="registration.php">📝 Registration</a>
    <a href="read tag.php">📡 Read Tag</a>
</nav>

<div class="container">
    <h2>📝 Registrasi User RFID</h2>

    <form method="POST">
        <label>UID RFID</label>
        <input type="text" name="uid" id="uid" readonly required placeholder="Tap kartu pada reader...">
        <div class="uid-hint">💡 Tap kartu RFID pada reader untuk auto-isi UID</div>

        <label>Nama Lengkap</label>
        <input type="text" name="name" required placeholder="Masukkan nama lengkap">

        <label>Gender</label>
        <select name="gender" required>
            <option value="">-- Pilih Gender --</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>

        <label>Email</label>
        <input type="email" name="email" required placeholder="contoh@email.com">

        <label>Mobile</label>
        <input type="text" name="mobile" required placeholder="08xxxxxxxxxx">

        <button type="submit" name="submit">💾 Simpan Data</button>
    </form>

    <?php if ($message): ?>
        <div class="message <?= $messageType; ?>">
            <?= htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
</div>

<!-- ===== AUTO AMBIL UID RFID DARI CLOUD ===== -->
<script>
setInterval(() => {
    fetch("read tag user data.php")
        .then(res => res.text())
        .then(uid => {
            uid = uid.trim();
            if (/^[0-9A-F]{8}$/.test(uid)) {
                document.getElementById("uid").value = uid;
            }
        });
}, 1000);
</script>

</body>
</html>
