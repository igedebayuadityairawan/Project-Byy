<?php
/**
 * API: Statistik Absensi Hari Ini
 * Returns JSON jumlah absensi per sesi
 */

require 'database.php';

date_default_timezone_set('Asia/Makassar');

header("Content-Type: application/json");
header("Cache-Control: no-cache, must-revalidate");

$pdo = Database::connect();

/* ===== TOTAL HARI INI ===== */
$sqlTotal = "SELECT COUNT(*) as total FROM log_absensi WHERE DATE(waktu) = CURDATE()";
$total = $pdo->query($sqlTotal)->fetch(PDO::FETCH_ASSOC)['total'];

/* ===== PER SESI ===== */
$sqlSesi = "
    SELECT sesi, COUNT(*) as jumlah 
    FROM log_absensi 
    WHERE DATE(waktu) = CURDATE() 
    GROUP BY sesi
";
$stmtSesi = $pdo->query($sqlSesi);
$sesiData = ['Pagi' => 0, 'Siang' => 0, 'Sore' => 0, 'Malam' => 0];

foreach ($stmtSesi as $row) {
    if (isset($sesiData[$row['sesi']])) {
        $sesiData[$row['sesi']] = (int) $row['jumlah'];
    }
}

/* ===== UNIQUE MAHASISWA HARI INI ===== */
$sqlUnique = "SELECT COUNT(DISTINCT uid) as unik FROM log_absensi WHERE DATE(waktu) = CURDATE()";
$unik = $pdo->query($sqlUnique)->fetch(PDO::FETCH_ASSOC)['unik'];

Database::disconnect();

echo json_encode([
    'total'   => (int) $total,
    'unik'    => (int) $unik,
    'pagi'    => $sesiData['Pagi'],
    'siang'   => $sesiData['Siang'],
    'sore'    => $sesiData['Sore'],
    'malam'   => $sesiData['Malam']
]);
?>
