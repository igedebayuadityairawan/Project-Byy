# 📋 Draft Project: Sistem Absensi Otomatis Berbasis ESP32 RFID RC522

**Nama Project:** `NodeMCU_RC522_Mysql`  
**Versi:** 2.0 (ESP32 Upgrade)  
**Tanggal:** 31 Maret 2026  
**Platform:** IoT — Wireless Sensor Network (WSN)

---

## 1. Konsep & Latar Belakang

### 1.1 Permasalahan
Sistem absensi konvensional (tanda tangan manual) memiliki kelemahan:
- Rentan manipulasi dan kecurangan
- Proses rekap data lambat dan tidak efisien
- Tidak ada pencatatan waktu yang akurat
- Sulit dimonitor secara real-time dari jarak jauh

### 1.2 Solusi yang Ditawarkan
Membangun **Sistem Absensi Otomatis** menggunakan teknologi **IoT (Internet of Things)** dan **Wireless Sensor Network (WSN)** dengan komponen:
- **RFID (Radio Frequency Identification)** untuk identifikasi pengguna tanpa kontak
- **Microcontroller ESP32** sebagai node sensor dan processing unit
- **Web Dashboard** untuk monitoring dan manajemen data secara real-time

### 1.3 Tujuan Project
1. Membangun sistem absensi otomatis berbasis RFID yang efisien dan akurat
2. Menyediakan dashboard web real-time untuk monitoring kehadiran
3. Mencatat sesi absensi otomatis berdasarkan waktu (Pagi/Siang/Sore/Malam)
4. Memberikan feedback langsung kepada pengguna melalui LCD, buzzer, dan LED
5. Menyimpan data absensi ke database cloud (MySQL) untuk analisis lebih lanjut

### 1.4 Manfaat
- **Efisiensi waktu** — proses absensi < 2 detik per orang
- **Akurasi data** — pencatatan otomatis tanpa human error
- **Real-time monitoring** — pantau kehadiran dari mana saja via browser
- **Skalabilitas** — mudah menambah node sensor baru
- **Hemat biaya** — menggunakan komponen open-source dan terjangkau

---

## 2. Arsitektur IoT — Wireless Sensor Network (WSN)

### 2.1 Model Arsitektur

Sistem ini menggunakan arsitektur **3-Tier IoT** yang terdiri dari:

| Layer | Nama | Komponen | Fungsi |
|-------|------|----------|--------|
| **Layer 1** | Perception Layer (Sensor Node) | ESP32 + RFID RC522 + LCD + Buzzer | Membaca kartu RFID, menampilkan status, memberikan feedback audio |
| **Layer 2** | Network Layer (Gateway) | WiFi (IEEE 802.11) + HTTP Protocol | Mengirim data UID dari sensor node ke server cloud |
| **Layer 3** | Application Layer (Cloud) | Apache + PHP + MySQL (XAMPP) | Menyimpan data, menyediakan API, menampilkan dashboard web |

### 2.2 Diagram Arsitektur Sistem

```mermaid
graph TB
    subgraph "🔵 LAYER 1 — Perception Layer (Sensor Node)"
        RFID["💳 RFID RC522<br/>13.56 MHz Reader"]
        CARD["🪪 Kartu RFID<br/>Mifare Classic 1K"]
        ESP["⚡ ESP32 DevKit V1<br/>Microcontroller"]
        LCD["📺 LCD I2C 16x2<br/>Visual Feedback"]
        BUZ["🔊 Active Buzzer<br/>Audio Feedback"]
        LED["💡 On-Board LED<br/>Status Indicator"]
    end

    subgraph "🟢 LAYER 2 — Network Layer (Gateway)"
        WIFI["📡 WiFi Router<br/>IEEE 802.11 b/g/n"]
        HTTP["🌐 HTTP POST<br/>REST API Protocol"]
        NTP["🕐 NTP Server<br/>pool.ntp.org"]
    end

    subgraph "🟣 LAYER 3 — Application Layer (Cloud Server)"
        APACHE["🖥️ Apache Web Server<br/>XAMPP / Localhost"]
        PHP["⚙️ PHP 8.x<br/>Backend Logic"]
        MYSQL["🗄️ MySQL Database<br/>nodemcu_rfidrc522_mysql"]
        DASH["📊 Web Dashboard<br/>Real-time Monitoring"]
        API["🔌 REST API<br/>JSON Endpoints"]
    end

    CARD -->|"Tap Kartu"| RFID
    RFID -->|"SPI Bus"| ESP
    ESP -->|"I2C Bus"| LCD
    ESP -->|"GPIO PWM"| BUZ
    ESP -->|"GPIO"| LED

    ESP -->|"WiFi Connect"| WIFI
    WIFI -->|"HTTP POST"| HTTP
    NTP -->|"Sync Waktu"| ESP
    HTTP -->|"POST /getUID.php"| APACHE

    APACHE --> PHP
    PHP --> MYSQL
    PHP --> API
    API --> DASH

    style RFID fill:#3b82f6,color:#fff
    style ESP fill:#22c55e,color:#fff
    style LCD fill:#f97316,color:#fff
    style BUZ fill:#eab308,color:#000
    style WIFI fill:#06b6d4,color:#fff
    style MYSQL fill:#a855f7,color:#fff
    style DASH fill:#ec4899,color:#fff
```

### 2.3 Konsep Wireless Sensor Network (WSN)

```mermaid
graph LR
    subgraph "Sensor Node (ESP32)"
        SN1["🔵 Node 1<br/>Ruang A"]
        SN2["🔵 Node 2<br/>Ruang B"]
        SN3["🔵 Node N<br/>Ruang ..."]
    end

    subgraph "Sink Node / Gateway"
        GW["📡 WiFi Access Point"]
    end

    subgraph "Cloud Server"
        SRV["🖥️ Web Server<br/>+ Database"]
    end

    subgraph "End User"
        ADM["👨‍💻 Admin<br/>Web Browser"]
    end

    SN1 -->|WiFi| GW
    SN2 -->|WiFi| GW
    SN3 -->|WiFi| GW
    GW -->|HTTP| SRV
    SRV -->|Dashboard| ADM
```

> [!NOTE]
> Dalam arsitektur WSN ini, setiap ESP32 bertindak sebagai **Sensor Node** yang membaca data RFID dan mengirimkannya ke **Sink Node** (server) melalui jaringan WiFi. Server berfungsi sebagai pusat pengolahan dan penyimpanan data.

---

## 3. Komponen Hardware

### 3.1 Daftar Komponen

| No | Komponen | Spesifikasi | Qty | Fungsi |
|----|----------|-------------|-----|--------|
| 1 | ESP32 DevKit V1 | Dual-core 240MHz, WiFi + BLE | 1 | Microcontroller utama |
| 2 | RFID Reader MFRC522 | 13.56 MHz, SPI Interface | 1 | Membaca UID kartu RFID |
| 3 | Kartu RFID Mifare | 13.56 MHz, 1KB Memory | ≥2 | Identitas pengguna |
| 4 | LCD I2C 16x2 | HD44780 + PCF8574 I2C Backpack | 1 | Menampilkan status absensi |
| 5 | Active Buzzer | 3.3V/5V, Piezo | 1 | Feedback suara (berhasil/gagal) |
| 6 | Breadboard | 830 tie-points | 1 | Prototyping circuit |
| 7 | Kabel Jumper | Male-Male, Male-Female | ~20 | Koneksi antar komponen |
| 8 | Kabel Micro USB | Data + Power | 1 | Programming + Power supply |

### 3.2 Skema Wiring / Pengkabelan

```
┌──────────────────────────────────────────────────────────────────────┐
│                    WIRING DIAGRAM ESP32 + PERIPHERALS                │
├──────────────────────────────────────────────────────────────────────┤
│                                                                      │
│  ┌─────────────┐         ┌─────────────────┐                        │
│  │  RFID RC522  │         │    ESP32         │                       │
│  │             │         │    DevKit V1     │                        │
│  │  SDA ───────┼────────►│ GPIO 5  (SS)    │                        │
│  │  SCK ───────┼────────►│ GPIO 18 (SCK)   │                        │
│  │  MOSI ──────┼────────►│ GPIO 23 (MOSI)  │                        │
│  │  MISO ──────┼────────►│ GPIO 19 (MISO)  │                        │
│  │  RST ───────┼────────►│ GPIO 27 (RST)   │                        │
│  │  3.3V ──────┼────────►│ 3V3             │                        │
│  │  GND ───────┼────────►│ GND             │                        │
│  └─────────────┘         │                 │                        │
│                          │                 │                        │
│  ┌─────────────┐         │                 │                        │
│  │  LCD I2C    │         │                 │                        │
│  │  16x2       │         │                 │                        │
│  │  SDA ───────┼────────►│ GPIO 21 (SDA)   │                        │
│  │  SCL ───────┼────────►│ GPIO 22 (SCL)   │                        │
│  │  VCC ───────┼────────►│ VIN   (5V)      │                        │
│  │  GND ───────┼────────►│ GND             │                        │
│  └─────────────┘         │                 │                        │
│                          │                 │                        │
│  ┌─────────────┐         │                 │                        │
│  │  BUZZER     │         │                 │                        │
│  │  (+) ───────┼────────►│ GPIO 4  (PWM)   │                        │
│  │  (-) ───────┼────────►│ GND             │                        │
│  └─────────────┘         │                 │                        │
│                          │                 │                        │
│  ┌─────────────┐         │                 │                        │
│  │  ON-BOARD   │         │                 │                        │
│  │  LED        │─────────│ GPIO 2 (Built-in)│                       │
│  └─────────────┘         └─────────────────┘                        │
│                                                                      │
└──────────────────────────────────────────────────────────────────────┘
```

### 3.3 Pin Mapping (Ringkasan)

| Peripheral | Pin Peripheral | Pin ESP32 | Protocol |
|-----------|---------------|-----------|----------|
| RFID SDA | SDA | GPIO 5 | SPI (SS) |
| RFID SCK | SCK | GPIO 18 | SPI (CLK) |
| RFID MOSI | MOSI | GPIO 23 | SPI (MOSI) |
| RFID MISO | MISO | GPIO 19 | SPI (MISO) |
| RFID RST | RST | GPIO 27 | Digital |
| RFID VCC | 3.3V | 3V3 | Power |
| LCD SDA | SDA | GPIO 21 | I2C (Data) |
| LCD SCL | SCL | GPIO 22 | I2C (Clock) |
| LCD VCC | VCC | VIN (5V) | Power |
| Buzzer (+) | Signal | GPIO 4 | PWM (2700Hz) |
| On-Board LED | - | GPIO 2 | Digital |

> [!IMPORTANT]
> **Perhatian Wiring:**
> - RFID RC522 harus dihubungkan ke **3.3V**, BUKAN 5V (bisa merusak modul!)
> - LCD I2C menggunakan **VIN (5V)** karena membutuhkan tegangan lebih tinggi
> - GPIO 22 digunakan untuk I2C SCL, sehingga RST RFID dipindah ke GPIO 27

---

## 4. Software yang Diperlukan

### 4.1 Development Tools

| No | Software | Versi | Fungsi |
|----|----------|-------|--------|
| 1 | **Arduino IDE** | 2.x | Menulis & upload firmware ESP32 |
| 2 | **XAMPP** | 8.x | Apache + MySQL + PHP server lokal |
| 3 | **phpMyAdmin** | (bundled XAMPP) | Manajemen database MySQL |
| 4 | **Web Browser** | Chrome/Edge/Firefox | Mengakses web dashboard |
| 5 | **VS Code** (opsional) | Latest | Code editor untuk PHP/HTML/CSS/JS |

### 4.2 ESP32 Board Manager & Libraries

#### Board Manager
```
URL: https://raw.githubusercontent.com/espressif/arduino-esp32/gh-pages/package_esp32_index.json
Board: ESP32 Dev Module
```

#### Arduino Libraries

| No | Library | Versi | Fungsi |
|----|---------|-------|--------|
| 1 | `MFRC522` | 1.4.x | Driver RFID Reader RC522 |
| 2 | `LiquidCrystal_I2C` | 1.1.x | Driver LCD 16x2 via I2C |
| 3 | `WiFi.h` | (built-in ESP32) | Koneksi WiFi |
| 4 | `HTTPClient.h` | (built-in ESP32) | HTTP POST request |
| 5 | `SPI.h` | (built-in ESP32) | Komunikasi SPI dengan RFID |
| 6 | `Wire.h` | (built-in ESP32) | Komunikasi I2C dengan LCD |
| 7 | `time.h` | (built-in) | NTP time synchronization |

### 4.3 Server-Side Stack

| Komponen | Teknologi | Versi |
|----------|-----------|-------|
| Web Server | Apache | 2.4.x |
| Backend | PHP | 8.x |
| Database | MySQL / MariaDB | 10.x |
| Frontend | HTML5, CSS3, JavaScript | - |
| Font | Google Fonts (Inter) | - |
| Library JS | jQuery | 3.7.1 |

---

## 5. Skema Database MySQL

### 5.1 Nama Database
```
nodemcu_rfidrc522_mysql
```

### 5.2 Tabel-Tabel

#### Tabel 1: `table_nodemcu_rfidrc522_mysql` — Data User RFID

```sql
CREATE TABLE table_nodemcu_rfidrc522_mysql (
    id       VARCHAR(8) PRIMARY KEY,   -- UID RFID (8 karakter hex)
    name     VARCHAR(100) NOT NULL,    -- Nama lengkap
    gender   VARCHAR(10),             -- Male / Female
    email    VARCHAR(100),            -- Email
    mobile   VARCHAR(20)              -- Nomor HP
);
```

#### Tabel 2: `log_absensi` — Log Absensi

```sql
CREATE TABLE log_absensi (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    uid     VARCHAR(8) NOT NULL,       -- UID RFID
    waktu   DATETIME NOT NULL,         -- Timestamp absensi
    sesi    VARCHAR(10) DEFAULT 'Pagi' -- Sesi: Pagi/Siang/Sore/Malam
);
```

#### Tabel 3: `node_control` — Kontrol Node ESP32

```sql
CREATE TABLE node_control (
    id          INT PRIMARY KEY DEFAULT 1,
    sleep_mode  TINYINT(1) DEFAULT 0   -- 0=Active, 1=Sleep
);

-- Insert default row
INSERT INTO node_control (id, sleep_mode) VALUES (1, 0);
```

### 5.3 Relasi Antar Tabel

```mermaid
erDiagram
    table_nodemcu_rfidrc522_mysql {
        VARCHAR id PK "UID RFID (8 hex)"
        VARCHAR name "Nama Lengkap"
        VARCHAR gender "Male/Female"
        VARCHAR email "Email"
        VARCHAR mobile "No HP"
    }

    log_absensi {
        INT id PK "Auto Increment"
        VARCHAR uid FK "UID RFID"
        DATETIME waktu "Timestamp"
        VARCHAR sesi "Pagi/Siang/Sore/Malam"
    }

    node_control {
        INT id PK "Always 1"
        TINYINT sleep_mode "0=Active, 1=Sleep"
    }

    table_nodemcu_rfidrc522_mysql ||--o{ log_absensi : "has many"
```

### 5.4 Definisi Sesi Otomatis

| Sesi | Jam Mulai | Jam Selesai | Ditentukan Oleh |
|------|-----------|-------------|-----------------|
| **Pagi** | 06:00 | 11:59 | ESP32 (NTP) + PHP Server |
| **Siang** | 12:00 | 14:59 | ESP32 (NTP) + PHP Server |
| **Sore** | 15:00 | 17:59 | ESP32 (NTP) + PHP Server |
| **Malam** | 18:00 | 05:59 | ESP32 (NTP) + PHP Server |

---

## 6. Struktur File Project

```
📁 NodeMCU_RC522_Mysql/
│
├── 📁 arduino/                          # Firmware ESP32
│   ├── 📄 NodeMCU_V3_RFID_RC522_DB.ino # Firmware utama (519 baris)
│   ├── 📁 I2C_Scanner/                 # Tool scan alamat I2C
│   └── 📁 RFID_Troubleshoot/           # Tool diagnosa RFID
│
├── 📁 css/                              # (optional) External CSS
├── 📁 js/                               # (optional) External JS
├── 📁 img/                              # Gambar/asset
│
├── 📄 database.php                      # ⚙️ Koneksi Database (PDO)
├── 📄 UIDContainer.php                  # 📦 Temporary UID storage
│
├── 📄 home.php                          # 🏠 Dashboard utama (895 baris)
│   ├── Live Clock + Sesi
│   ├── Statistik absensi hari ini
│   ├── Kontrol node (Sleep/Wake)
│   ├── 5 Tap terakhir (real-time table)
│   └── Toast notification (real-time)
│
├── 📄 registration.php                  # 📝 Form registrasi user RFID
├── 📄 user data.php                     # 📋 Tabel data absensi lengkap
├── 📄 read tag.php                      # 📡 Scan kartu real-time + toast
├── 📄 log_absensi.php                   # 📃 Log absensi (basic view)
│
├── 📄 getUID.php                        # 🔌 API Gateway: Terima UID dari ESP32
├── 📄 api_stats.php                     # 📊 API: Statistik absensi (JSON)
├── 📄 api_last_tap.php                  # 🔔 API: Last tap notification (JSON)
├── 📄 read_tag_realtime.php             # 📡 API: Realtime UID + user info (JSON)
├── 📄 read tag user data.php            # 📡 API: UID untuk form registrasi
├── 📄 check_sleep.php                   # 💤 API: Cek status sleep node
│
├── 📄 user data edit page.php           # ✏️ Edit data user
├── 📄 user data edit tb.php             # ✏️ Process edit user
├── 📄 user data delete page.php         # 🗑️ Hapus data user
│
├── 📄 insertDB.php                      # (legacy) Insert langsung ke DB
├── 📄 style.css                         # (legacy) CSS lama
├── 📄 jquery-3.7.1.min.js              # jQuery library
└── 📄 alter_sesi.sql                    # SQL migration: tambah kolom sesi
```

---

## 7. Alur Kerja Sistem (System Workflow)

### 7.1 Alur Tap Kartu RFID → Absensi

```mermaid
flowchart TD
    A["🪪 User Tap Kartu RFID"] --> B["📡 RFID RC522 Baca UID"]
    B --> C{"UID Terbaca?"}
    C -->|Tidak| D["🔊 Beep Error (3x)<br/>LCD: TAP GAGAL!"]
    C -->|Ya| E["📺 LCD: Mengirim data..."]
    E --> F{"WiFi Connected?"}
    F -->|Tidak| G["📺 LCD: WiFi PUTUS!<br/>🔊 Beep Panjang"]
    F -->|Ya| H["🌐 HTTP POST ke getUID.php<br/>Kirim: apikey + UID"]
    
    H --> I["⚙️ PHP Server: Validasi API Key"]
    I --> J["⚙️ PHP: Tentukan Sesi (Pagi/Siang/Sore/Malam)"]
    J --> K["🗄️ INSERT ke log_absensi"]
    K --> L["🗄️ SELECT nama dari table user"]
    L --> M["📤 Response: OK|Nama|Sesi"]
    
    M --> N{"Response OK?"}
    N -->|Ya| O["📺 LCD: Selamat [Sesi]!<br/>Nama Mahasiswa"]
    N -->|Tidak| P["📺 LCD: Server Error!<br/>🔊 Beep Error"]
    
    O --> Q{"Nama = UNKNOWN?"}
    Q -->|Ya| R["📺 LCD: Blm Terdaftar<br/>🔊 Beep Error"]
    Q -->|Tidak| S["🔊 Beep Success<br/>📺 LCD: Absen [Sesi] OK"]
    
    S --> T["⏱️ Delay 2 detik"]
    R --> T
    P --> T
    D --> T
    G --> T
    T --> U["📺 LCD: Kembali ke Layar Utama<br/>Menunggu kartu berikutnya..."]
    U --> A

    style A fill:#3b82f6,color:#fff
    style O fill:#22c55e,color:#fff
    style S fill:#22c55e,color:#fff
    style D fill:#ef4444,color:#fff
    style G fill:#ef4444,color:#fff
    style P fill:#ef4444,color:#fff
    style R fill:#f97316,color:#fff
```

### 7.2 Alur Real-time Notification (Web Dashboard)

```mermaid
sequenceDiagram
    participant User as 👤 User
    participant ESP as ⚡ ESP32
    participant Server as 🖥️ PHP Server
    participant DB as 🗄️ MySQL
    participant Browser as 🌐 Web Dashboard

    User->>ESP: Tap kartu RFID
    ESP->>Server: HTTP POST (UID + API Key)
    Server->>DB: INSERT log_absensi
    Server->>DB: SELECT nama user
    Server-->>ESP: "OK|Nama|Sesi"
    ESP->>ESP: LCD + Buzzer feedback

    loop Setiap 1 detik (Polling)
        Browser->>Server: GET api_last_tap.php
        Server->>DB: SELECT tap terakhir
        Server-->>Browser: JSON {uid, name, sesi, is_new}
        alt is_new = true
            Browser->>Browser: 🔔 Toast Notification + Sound
            Browser->>Browser: Update tabel & statistik
        end
    end
```

---

## 8. Fitur-Fitur Utama

### 8.1 Firmware ESP32
| No | Fitur | Deskripsi |
|----|-------|-----------|
| 1 | **RFID Reader** | Membaca UID kartu Mifare via SPI |
| 2 | **WiFi Client** | Koneksi otomatis ke jaringan WiFi |
| 3 | **NTP Sync** | Sinkronisasi waktu dari pool.ntp.org (UTC+8 WITA) |
| 4 | **Sesi Otomatis** | Deteksi sesi berdasarkan jam (Pagi/Siang/Sore/Malam) |
| 5 | **LCD Feedback** | Tampilan greeting, UID, nama, status pada LCD 16x2 |
| 6 | **Buzzer PWM** | Suara berbeda untuk sukses (1x beep) dan gagal (3x beep) |
| 7 | **Custom LCD Chars** | Karakter centang ✓, silang ✗, dan jam ⏰ |
| 8 | **Auto Reconnect** | Retry koneksi WiFi saat terputus |
| 9 | **API Key Auth** | Validasi keamanan antara ESP32 dan server |

### 8.2 Web Dashboard
| No | Fitur | Halaman |
|----|-------|---------|
| 1 | **Live Clock** | `home.php` — Jam real-time + sesi + hari |
| 2 | **Statistik Harian** | `home.php` — Total tap, per sesi (Pagi/Siang/Sore/Malam) |
| 3 | **Kontrol Node** | `home.php` — Sleep/Wake Up ESP32 dari web |
| 4 | **5 Tap Terakhir** | `home.php` — Tabel auto-refresh |
| 5 | **Toast Notification** | `home.php` + `read tag.php` — Pop-up + sound effect |
| 6 | **Registrasi User** | `registration.php` — Auto-fill UID dari reader |
| 7 | **Data Absensi** | `user data.php` — Tabel lengkap + badge sesi |
| 8 | **Scan Kartu Real-time** | `read tag.php` — Monitoring tap live |
| 9 | **CRUD User** | Edit + Delete data user |
| 10 | **Responsive Design** | Dark mode, mobile-friendly, glassmorphism |

### 8.3 API Endpoints

| Endpoint | Method | Input | Output | Fungsi |
|----------|--------|-------|--------|--------|
| `getUID.php` | POST | `apikey`, `UIDresult` | `OK\|Nama\|Sesi` | Gateway utama dari ESP32 |
| `api_stats.php` | GET | - | JSON `{total, pagi, siang, sore, malam}` | Statistik hari ini |
| `api_last_tap.php` | GET | - | JSON `{uid, name, sesi, is_new}` | Notifikasi real-time |
| `read_tag_realtime.php` | GET | - | JSON `{uid, name, gender, email}` | Data tap terakhir |
| `read tag user data.php` | GET | - | Plain text UID | UID untuk form registrasi |
| `check_sleep.php` | GET | - | `SLEEP` / `ACTIVE` | Status node ESP32 |

---

## 9. Protokol Komunikasi

### 9.1 ESP32 → Server (HTTP POST)

```
POST /NodeMCU_RC522_Mysql/getUID.php HTTP/1.1
Content-Type: application/x-www-form-urlencoded

apikey=ESP32_ABSENSI_2026&UIDresult=A1B2C3D4
```

### 9.2 Server → ESP32 (Response)

```
Format Berhasil:  OK|Nama Mahasiswa|Sesi
Format Gagal:     INVALID_KEY / NO_UID / DB_ERROR / INVALID_METHOD
```

### 9.3 Dashboard Polling (AJAX)

```javascript
// Setiap 1 detik
setInterval(() => {
    fetch("api_last_tap.php")
        .then(res => res.json())
        .then(data => {
            if (data.is_new) {
                showToast(data);     // Pop-up notification
                playBeepSuccess();   // Web Audio API sound
            }
        });
}, 1000);
```

---

## 10. Panduan Instalasi & Konfigurasi

### 10.1 Setup Server (XAMPP)

```
1. Install XAMPP (Apache + MySQL + PHP)
2. Start Apache dan MySQL dari XAMPP Control Panel
3. Copy folder project ke: C:\xampp\htdocs\NodeMCU_RC522_Mysql\
4. Buka phpMyAdmin: http://localhost/phpmyadmin
5. Buat database: nodemcu_rfidrc522_mysql
6. Buat tabel sesuai skema di Bagian 5
7. Akses dashboard: http://localhost/NodeMCU_RC522_Mysql/home.php
```

### 10.2 Setup Firmware ESP32

```
1. Install Arduino IDE 2.x
2. Tambahkan Board Manager URL ESP32
3. Install board "ESP32 Dev Module"
4. Install library: MFRC522, LiquidCrystal_I2C
5. Buka: arduino/NodeMCU_V3_RFID_RC522_DB.ino
6. Ubah konfigurasi WiFi:
   - ssid = "nama_wifi_anda"
   - password = "password_wifi"
7. Ubah IP server sesuai PC:
   - serverName = "http://IP_PC_ANDA/NodeMCU_RC522_Mysql/getUID.php"
8. Pilih Board: ESP32 Dev Module
9. Pilih Port: COM yang sesuai
10. Upload firmware
```

### 10.3 Konfigurasi Penting

| Parameter | File | Default | Keterangan |
|-----------|------|---------|------------|
| SSID WiFi | `.ino` | `smthlikeyou` | Sesuaikan dengan WiFi anda |
| Password WiFi | `.ino` | `12345678910` | Sesuaikan dengan WiFi anda |
| Server URL | `.ino` | `http://10.95.182.75/...` | Ganti dengan IP komputer server |
| API Key | `.ino` + `getUID.php` | `ESP32_ABSENSI_2026` | HARUS sama di kedua file |
| Timezone | `.ino` + PHP | `UTC+8 (WITA)` | Asia/Makassar |
| LCD Address | `.ino` | `0x27` | Scan dengan I2C_Scanner jika tidak terdeteksi |
| DB Name | `database.php` | `nodemcu_rfidrc522_mysql` | Harus sesuai phpMyAdmin |

> [!WARNING]
> **Pastikan ESP32 dan komputer server berada di jaringan WiFi yang SAMA!**
> Gunakan perintah `ipconfig` di Command Prompt untuk mengetahui IP komputer server.

---

## 11. Teknologi & Standar yang Digunakan

| Kategori | Teknologi | Standar/Protokol |
|----------|-----------|-----------------|
| RFID | MFRC522 | ISO/IEC 14443A, 13.56 MHz |
| MCU | ESP32 | Xtensa LX6 Dual-Core, WiFi 802.11 b/g/n |
| Komunikasi SPI | RFID ↔ ESP32 | Serial Peripheral Interface |
| Komunikasi I2C | LCD ↔ ESP32 | Inter-Integrated Circuit |
| Jaringan | WiFi | IEEE 802.11 b/g/n |
| Transport | HTTP/1.1 | RFC 7230-7235 |
| Waktu | NTP | Network Time Protocol (RFC 5905) |
| Database | MySQL | SQL (Structured Query Language) |
| Backend | PHP 8 | PSR-4, PDO |
| Frontend | HTML5, CSS3, JS ES6+ | W3C Standards |
| Audio Web | Web Audio API | W3C Web Audio API |

---

## 12. Diagram Use Case

```mermaid
graph LR
    subgraph "Aktor"
        MHS["👤 Mahasiswa"]
        ADM["👨‍💻 Admin"]
    end

    subgraph "Sistem Absensi ESP32 RFID"
        UC1["📋 Tap Kartu Absensi"]
        UC2["📊 Lihat Dashboard"]
        UC3["📝 Registrasi User"]
        UC4["📋 Lihat Data Absensi"]
        UC5["✏️ Edit Data User"]
        UC6["🗑️ Hapus Data User"]
        UC7["📡 Scan Kartu Real-time"]
        UC8["🎛️ Kontrol Node ESP32"]
        UC9["🔔 Terima Notifikasi"]
    end

    MHS --> UC1
    MHS --> UC9

    ADM --> UC2
    ADM --> UC3
    ADM --> UC4
    ADM --> UC5
    ADM --> UC6
    ADM --> UC7
    ADM --> UC8
    ADM --> UC9
```

---

## 13. Rencana Pengembangan Lanjutan

| No | Fitur | Prioritas | Status |
|----|-------|-----------|--------|
| 1 | Export data absensi ke Excel/PDF | 🔴 Tinggi | Belum |
| 2 | Login admin (autentikasi) | 🔴 Tinggi | Belum |
| 3 | Multi-node support (banyak ruangan) | 🟡 Sedang | Belum |
| 4 | Grafik/chart statistik absensi | 🟡 Sedang | Belum |
| 5 | Filter data per tanggal/bulan | 🟡 Sedang | Belum |
| 6 | Mobile app (Android/iOS) | 🟢 Rendah | Belum |
| 7 | MQTT protocol (replace HTTP polling) | 🟢 Rendah | Belum |
| 8 | Deep sleep mode ESP32 | 🟢 Rendah | Partial |

---

> [!TIP]
> Dokumen ini dapat dijadikan referensi untuk **laporan tugas akhir, skripsi, atau dokumentasi project IoT**. Diagram arsitektur dan flowchart menggunakan format Mermaid yang dapat dirender di GitHub, VS Code, dan berbagai platform markdown modern.
