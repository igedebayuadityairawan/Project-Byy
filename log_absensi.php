<?php
require 'database.php';
$pdo = Database::connect();
$sql = "SELECT * FROM log_absensi ORDER BY waktu DESC";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Log Absensi</title>
</head>
<body>
<h2>Log Absensi (Cloud Monitoring)</h2>

<table border="1" cellpadding="5">
<tr>
    <th>No</th>
    <th>UID</th>
    <th>Waktu</th>
</tr>

<?php
$no = 1;
foreach ($pdo->query($sql) as $row) {
    echo "<tr>";
    echo "<td>".$no++."</td>";
    echo "<td>".$row['uid']."</td>";
    echo "<td>".$row['waktu']."</td>";
    echo "</tr>";
}
Database::disconnect();
?>
</table>

</body>
</html>
