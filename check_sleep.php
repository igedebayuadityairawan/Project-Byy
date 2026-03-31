<?php
$conn = new mysqli("localhost", "root", "", "nodemcu_rfidrc522_mysql");

$query = $conn->query("SELECT sleep_mode FROM node_control WHERE id=1");
$data = $query->fetch_assoc();

if ($data['sleep_mode'] == 1) {
    echo "SLEEP";
} else {
    echo "ACTIVE";
}
?>
