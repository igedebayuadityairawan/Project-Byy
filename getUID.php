<?php
/**
 * Sink / Gateway Node
 * Wireless Sensor Network (WSN)
 * 
 * Response Format: OK|NamaMahasiswa|Sesi
 */

require 'database.php';

/* ===== SET TIMEZONE WITA (UTC+8) ===== */
date_default_timezone_set('Asia/Makassar');

define("API_KEY", "ESP32_ABSENSI_2026");

/* ===== PAKSA RESPONSE TEXT ===== */
header("Content-Type: text/plain");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo "INVALID_METHOD";
    exit;
}

/* ===== VALIDASI API KEY ===== */
if (!isset($_POST['apikey']) || $_POST['apikey'] !== API_KEY) {
    echo "INVALID_KEY";
    exit;
}

/* ===== VALIDASI UID ===== */
if (!isset($_POST['UIDresult']) || empty($_POST['UIDresult'])) {
    echo "NO_UID";
    exit;
}

$uid = $_POST['UIDresult'];

/* ===== TENTUKAN SESI BERDASARKAN JAM ===== */
$hour = (int) date('G'); // 0-23
if ($hour >= 6 && $hour < 12) {
    $sesi = 'Pagi';
} elseif ($hour >= 12 && $hour < 15) {
    $sesi = 'Siang';
} elseif ($hour >= 15 && $hour < 18) {
    $sesi = 'Sore';
} else {
    $sesi = 'Malam';
}

try {
    $pdo = Database::connect();

    /* ===== SIMPAN LOG ABSENSI DENGAN SESI ===== */
    $sql = "INSERT INTO log_absensi (uid, waktu, sesi) VALUES (?, NOW(), ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$uid, $sesi]);

    /* ===== CARI NAMA MAHASISWA ===== */
    $sqlUser = "SELECT name FROM table_nodemcu_rfidrc522_mysql WHERE id = ?";
    $stmtUser = $pdo->prepare($sqlUser);
    $stmtUser->execute([$uid]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    $nama = ($user && !empty($user['name'])) ? $user['name'] : 'UNKNOWN';

    Database::disconnect();

    /* ===== RESPONSE KAYA INFO UNTUK ESP32 ===== */
    /* Format: OK|Nama|Sesi */
    echo "OK|" . $nama . "|" . $sesi;

} catch (Exception $e) {
    echo "DB_ERROR";
}
?>
