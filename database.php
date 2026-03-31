<?php
/**
 * Cloud Database Layer
 * Sistem Wireless Sensor Network (WSN)
 * ESP32 RFID RC522 Attendance System
 */

class Database
{
    /* ===== KONFIGURASI DATABASE (TIDAK DIUBAH) ===== */
    private static $dbName = 'nodemcu_rfidrc522_mysql';
    private static $dbHost = 'localhost';
    private static $dbUsername = 'root';
    private static $dbUserPassword = '';

    /* ===== PDO CONNECTION ===== */
    private static $cont = null;

    /* ===== BLOK INSTANSIASI ===== */
    public function __construct()
    {
        die('Init function is not allowed');
    }

    /* ===== CONNECT (CLOUD ACCESS POINT) ===== */
    public static function connect()
    {
        if (self::$cont == null) {
            try {
                self::$cont = new PDO(
                    "mysql:host=" . self::$dbHost . ";dbname=" . self::$dbName,
                    self::$dbUsername,
                    self::$dbUserPassword
                );

                /* ===== ERROR MODE ===== */
                self::$cont->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            } catch (PDOException $e) {
                die("Cloud Database Connection Failed: " . $e->getMessage());
            }
        }
        return self::$cont;
    }

    /* ===== DISCONNECT ===== */
    public static function disconnect()
    {
        self::$cont = null;
    }
}
?>
