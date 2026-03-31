<?php
/**
 * Realtime UID + User + Sesi Provider (JSON)
 */

require 'database.php';

header("Content-Type: application/json");
header("Cache-Control: no-cache, must-revalidate");

$pdo = Database::connect();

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
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

Database::disconnect();

if ($data && preg_match('/^[0-9A-F]{8}$/', $data['uid'])) {
    echo json_encode($data);
} else {
    echo json_encode([]);
}
