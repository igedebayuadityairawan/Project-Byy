<?php
/**
 * Cloud Monitoring Absensi WSN
 * ESP32 RFID RC522 — Data Absensi + Sesi
 */

require 'database.php';

$pdo = Database::connect();

/* ===== JOIN DATA ABSENSI + DATA USER ===== */
$sql = "
    SELECT 
        l.uid,
        l.waktu,
        l.sesi,
        u.name,
        u.gender,
        u.email,
        u.mobile
    FROM log_absensi l
    LEFT JOIN table_nodemcu_rfidrc522_mysql u
        ON l.uid = u.id
    ORDER BY l.waktu DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$dataAbsensi = $stmt->fetchAll(PDO::FETCH_ASSOC);

Database::disconnect();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Absensi — Sistem Absensi ESP32 RFID</title>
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
    max-width: 1100px;
    margin: 20px auto;
    background: var(--bg-card);
    border: 1px solid var(--border);
    padding: 24px;
    border-radius: 16px;
}

.container h2 {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    font-weight: 600;
    padding: 10px 8px;
    border-bottom: 2px solid var(--border);
    text-align: left;
}

td {
    padding: 12px 8px;
    border-bottom: 1px solid rgba(51, 65, 85, 0.5);
    font-size: 13px;
    color: var(--text-secondary);
}

tr:hover td {
    color: var(--text-primary);
    background: rgba(59, 130, 246, 0.05);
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

.uid-mono {
    font-family: 'Courier New', monospace;
    font-size: 12px;
    background: rgba(59, 130, 246, 0.1);
    padding: 2px 8px;
    border-radius: 6px;
    color: var(--accent-blue);
    border: 1px solid rgba(59, 130, 246, 0.2);
}

.empty-state {
    text-align: center;
    padding: 40px;
    color: var(--text-muted);
}

@media (max-width: 768px) {
    .container { padding: 14px; }
    table { font-size: 12px; }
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
    <a class="active" href="user data.php">📋 User Data</a>
    <a href="registration.php">📝 Registration</a>
    <a href="read tag.php">📡 Read Tag</a>
</nav>

<div class="container">
    <h2>📋 Data Absensi (Cloud Monitoring)</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>UID RFID</th>
                <th>Nama</th>
                <th>Gender</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Sesi</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($dataAbsensi) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach ($dataAbsensi as $row): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><span class="uid-mono"><?= htmlspecialchars($row['uid']); ?></span></td>
                    <td><?= htmlspecialchars($row['name'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($row['gender'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($row['email'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($row['mobile'] ?? '-'); ?></td>
                    <td>
                        <?php
                        $sesi = $row['sesi'] ?? '-';
                        $bc = 'badge-siang';
                        if ($sesi === 'Pagi') $bc = 'badge-pagi';
                        elseif ($sesi === 'Sore') $bc = 'badge-sore';
                        elseif ($sesi === 'Malam') $bc = 'badge-malam';
                        ?>
                        <span class="badge-sesi <?= $bc ?>"><?= htmlspecialchars($sesi) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['waktu']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="empty-state">Belum ada data absensi</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
