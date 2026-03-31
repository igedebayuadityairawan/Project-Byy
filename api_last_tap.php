<?php
/**
 * API: Last Tap (Real-time Notification)
 * Returns JSON of the most recent tap within last 10 seconds
 */

require 'database.php';

date_default_timezone_set('Asia/Makassar');

header("Content-Type: application/json");
header("Cache-Control: no-cache, must-revalidate");

$pdo = Database::connect();

/* ===== AMBIL TAP TERAKHIR ===== */
$sql = "
    SELECT 
        l.uid,
        l.waktu,
        l.sesi,
        u.name,
        u.gender,
        TIMESTAMPDIFF(SECOND, l.waktu, NOW()) AS selisih_detik
    FROM log_absensi l
    LEFT JOIN table_nodemcu_rfidrc522_mysql u
        ON l.uid = u.id
    ORDER BY l.waktu DESC
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

Database::disconnect();

if ($data) {
    $isNew = ((int)$data['selisih_detik'] <= 10);
    
    echo json_encode([
        'uid'    => $data['uid'],
        'name'   => $data['name'] ?? 'Unknown',
        'sesi'   => $data['sesi'] ?? '-',
        'waktu'  => $data['waktu'],
        'gender' => $data['gender'] ?? '-',
        'is_new' => $isNew
    ]);
} else {
    echo json_encode(['is_new' => false]);
}
?>
