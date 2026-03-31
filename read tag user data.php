<?php
/**
 * UID Provider (Cloud → Web)
 * Wireless Sensor Network (WSN)
 * Output: TEXT ONLY (NO HTML)
 */

require 'database.php';

/* ===== PAKSA OUTPUT TEKS ===== */
header("Content-Type: text/plain");
header("Cache-Control: no-cache, must-revalidate");

/* ===== AMBIL UID TERAKHIR ===== */
$pdo = Database::connect();

$sql = "SELECT uid FROM log_absensi ORDER BY waktu DESC LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

Database::disconnect();

/* ===== OUTPUT AMAN ===== */
if ($data && isset($data['uid'])) {

    // Pastikan hanya UID RFID (HEX)
    $uid = strtoupper(trim($data['uid']));

    if (preg_match('/^[0-9A-F]{8}$/', $uid)) {
        echo $uid;
    } else {
        echo "";
    }

} else {
    echo "";
}
