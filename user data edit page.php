<?php
require 'database.php';

$id = $_GET['id'] ?? null;

if ($id === null) {
    header("Location: user data.php");
    exit;
}

$pdo = Database::connect();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!empty($_POST)) {
    $name   = $_POST['name'];
    $gender = $_POST['gender'];
    $email  = $_POST['email'];
    $mobile = $_POST['mobile'];

    $sql = "UPDATE table_nodemcu_rfidrc522_mysql 
            SET name = ?, gender = ?, email = ?, mobile = ?
            WHERE id = ?";
    $q = $pdo->prepare($sql);
    $q->execute([$name, $gender, $email, $mobile, $id]);

    Database::disconnect();
    header("Location: user data.php");
    exit;
}

$sql = "SELECT * FROM table_nodemcu_rfidrc522_mysql WHERE id = ?";
$q = $pdo->prepare($sql);
$q->execute([$id]);
$data = $q->fetch(PDO::FETCH_ASSOC);

Database::disconnect();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Project Absen Otomatis Menggunakan ESP32 dan RFID-RC522</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #f2f5f9, #e6ecf3);
            color: #2c3e50;
            text-align: center;
        }

        h2 {
            margin-top: 30px;
            font-weight: 600;
        }

        /* ===== NAVBAR ===== */
        ul.topnav {
            list-style: none;
            padding: 0;
            margin: 25px auto;
            display: flex;
            justify-content: center;
            background: linear-gradient(135deg, #1f3c88, #3f72af);
            border-radius: 12px;
            width: 75%;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        ul.topnav li a {
            display: block;
            padding: 14px 22px;
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            transition: 0.3s ease;
        }

        ul.topnav li a:hover {
            background: rgba(255,255,255,0.15);
        }

        ul.topnav li a.active {
            background: #4ea8de;
            border-radius: 10px;
        }

        /* ===== CARD FORM ===== */
        .card {
            background: #ffffff;
            width: 420px;
            margin: 30px auto;
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(0,0,0,0.15);
            padding: 25px;
            text-align: left;
        }

        .card h3 {
            text-align: center;
            margin-bottom: 20px;
        }

        /* ===== FORM ===== */
        label {
            font-size: 13px;
            font-weight: 500;
            display: block;
            margin-top: 12px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border-radius: 8px;
            border: 1px solid #ccd6e0;
            font-size: 14px;
        }

        input[readonly] {
            background: #f3f6fa;
            cursor: not-allowed;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #4ea8de;
            box-shadow: 0 0 5px rgba(78,168,222,0.5);
        }

        /* ===== BUTTON ===== */
        .btn {
            margin-top: 20px;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: none;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            background: linear-gradient(135deg, #1f3c88, #4ea8de);
            color: #fff;
            transition: 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            .card {
                width: 90%;
            }
            ul.topnav {
                width: 95%;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<h2>Project Absen Otomatis Menggunakan ESP32 dan RFID-RC522</h2>

<ul class="topnav">
    <li><a href="home.php">Home</a></li>
    <li><a class="active" href="user data.php">User Data</a></li>
    <li><a href="registration.php">Registration</a></li>
    <li><a href="read tag.php">Read Tag</a></li>
</ul>

<div class="card">
    <h3>Edit User Data</h3>

    <form method="post">
        <label>UID</label>
        <input type="text" value="<?php echo htmlspecialchars($data['id']); ?>" readonly>

        <label>Name</label>
        <input name="name" type="text" value="<?php echo htmlspecialchars($data['name']); ?>" required>

        <label>Gender</label>
        <select name="gender" required>
            <option value="Male" <?php if($data['gender']=="Male") echo "selected"; ?>>Male</option>
            <option value="Female" <?php if($data['gender']=="Female") echo "selected"; ?>>Female</option>
        </select>

        <label>Email</label>
        <input name="email" type="email" value="<?php echo htmlspecialchars($data['email']); ?>" required>

        <label>Mobile Number</label>
        <input name="mobile" type="text" value="<?php echo htmlspecialchars($data['mobile']); ?>" required>

        <button type="submit" class="btn">Update User Data</button>
    </form>
</div>

</body>
</html>
