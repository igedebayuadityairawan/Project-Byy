/*
 * ==========================================
 * TROUBLESHOOTING RFID RC522 + ESP32
 * ==========================================
 * Upload sketch ini untuk diagnosa masalah
 * RFID yang tidak mendeteksi kartu.
 *
 * Buka Serial Monitor (115200 baud) dan
 * ikuti instruksi yang muncul.
 * ==========================================
 */

#include <SPI.h>
#include <MFRC522.h>

#define SS_PIN 5
#define RST_PIN 22

MFRC522 mfrc522(SS_PIN, RST_PIN);

void setup() {
  Serial.begin(115200);
  delay(1000);

  Serial.println("");
  Serial.println("==========================================");
  Serial.println(" TROUBLESHOOTING RFID RC522 + ESP32");
  Serial.println("==========================================");
  Serial.println("");

  /* ===== TEST 1: INIT SPI ===== */
  Serial.println("[TEST 1] Inisialisasi SPI...");
  SPI.begin();
  Serial.println("  ✅ SPI berhasil diinisialisasi");
  Serial.println("");

  /* ===== TEST 2: INIT RFID ===== */
  Serial.println("[TEST 2] Inisialisasi RFID RC522...");
  mfrc522.PCD_Init();
  delay(500);
  Serial.println("  ✅ PCD_Init() selesai");
  Serial.println("");

  /* ===== TEST 3: CEK KONEKSI SPI ===== */
  Serial.println("[TEST 3] Cek koneksi SPI ke RFID...");
  byte version = mfrc522.PCD_ReadRegister(mfrc522.VersionReg);
  Serial.print("  Firmware Version: 0x");
  Serial.println(version, HEX);

  if (version == 0x00 || version == 0xFF) {
    Serial.println("");
    Serial.println("  ❌ GAGAL! RFID TIDAK TERDETEKSI!");
    Serial.println("");
    Serial.println("  ========= KEMUNGKINAN MASALAH =========");
    Serial.println("");
    Serial.println("  1. KABEL TIDAK TERSAMBUNG / LONGGAR");
    Serial.println("     Cek semua kabel berikut:");
    Serial.println("     ┌──────────┬──────────┐");
    Serial.println("     │ RFID Pin │ ESP32 Pin│");
    Serial.println("     ├──────────┼──────────┤");
    Serial.println("     │ SDA      │ GPIO 5   │");
    Serial.println("     │ SCK      │ GPIO 18  │");
    Serial.println("     │ MOSI     │ GPIO 23  │");
    Serial.println("     │ MISO     │ GPIO 19  │");
    Serial.println("     │ RST      │ GPIO 22  │");
    Serial.println("     │ 3.3V     │ 3.3V     │");
    Serial.println("     │ GND      │ GND      │");
    Serial.println("     └──────────┴──────────┘");
    Serial.println("");
    Serial.println("  2. KABEL JUMPER RUSAK");
    Serial.println("     Coba ganti kabel satu per satu");
    Serial.println("");
    Serial.println("  3. RFID PAKAI 5V (SALAH!)");
    Serial.println("     RC522 harus pakai 3.3V, BUKAN 5V!");
    Serial.println("");
    Serial.println("  4. MODUL RFID RUSAK");
    Serial.println("     Coba modul RFID lain jika ada");
    Serial.println("");
    Serial.println("  >> Perbaiki kabel lalu RESET ESP32 <<");
    Serial.println("==========================================");
    while (true) { delay(1000); }  // Stop di sini
  }

  if (version == 0x91) {
    Serial.println("  ✅ MFRC522 v1.0 terdeteksi");
  } else if (version == 0x92) {
    Serial.println("  ✅ MFRC522 v2.0 terdeteksi");
  } else if (version == 0x88) {
    Serial.println("  ✅ Clone/FM17522 terdeteksi");
  } else {
    Serial.print("  ⚠️  Versi tidak dikenal: 0x");
    Serial.println(version, HEX);
  }
  Serial.println("");

  /* ===== TEST 4: SELF TEST ===== */
  Serial.println("[TEST 4] Self-test RFID...");
  bool selfTest = mfrc522.PCD_PerformSelfTest();
  if (selfTest) {
    Serial.println("  ✅ Self-test PASSED!");
  } else {
    Serial.println("  ⚠️  Self-test FAILED");
    Serial.println("  (Bisa jadi normal di beberapa modul clone)");
  }

  // Re-init setelah self test
  mfrc522.PCD_Init();
  delay(500);
  Serial.println("");

  /* ===== TEST 5: CEK GAIN/ANTENNA ===== */
  Serial.println("[TEST 5] Cek antenna gain...");
  byte gain = mfrc522.PCD_GetAntennaGain();
  Serial.print("  Antenna Gain saat ini: ");
  Serial.println(gain >> 4);

  // Set ke maximum gain untuk jangkauan lebih baik
  mfrc522.PCD_SetAntennaGain(mfrc522.RxGain_max);
  byte newGain = mfrc522.PCD_GetAntennaGain();
  Serial.print("  Antenna Gain setelah MAX: ");
  Serial.println(newGain >> 4);
  Serial.println("  ✅ Gain dinaikkan ke maximum");
  Serial.println("");

  /* ===== SEMUA TEST SELESAI ===== */
  Serial.println("==========================================");
  Serial.println(" SEMUA TEST SELESAI!");
  Serial.println("==========================================");
  Serial.println("");
  Serial.println(" Sekarang coba tempel kartu RFID...");
  Serial.println(" (Tempel DEKAT ke antena RFID, jarak < 3cm)");
  Serial.println("");
  Serial.println(" Tips jika kartu tidak terbaca:");
  Serial.println("  - Tempel kartu TEPAT di atas kumparan");
  Serial.println("  - Coba kartu/keychain LAIN");
  Serial.println("  - Pastikan kartu jenis MIFARE (13.56MHz)");
  Serial.println("  - Jangan tempel lewat benda logam/tebal");
  Serial.println("");
  Serial.println("==========================================");
  Serial.println("");
}

void loop() {
  // Coba baca kartu terus menerus
  if (mfrc522.PICC_IsNewCardPresent()) {
    if (mfrc522.PICC_ReadCardSerial()) {

      Serial.println("🎉 KARTU TERDETEKSI!");
      Serial.println("");

      // Tampilkan UID
      Serial.print("  UID: ");
      for (byte i = 0; i < mfrc522.uid.size; i++) {
        if (mfrc522.uid.uidByte[i] < 0x10) Serial.print("0");
        Serial.print(mfrc522.uid.uidByte[i], HEX);
        if (i < mfrc522.uid.size - 1) Serial.print(" ");
      }
      Serial.println("");

      // UID dalam format string (seperti yang dikirim ke server)
      Serial.print("  UID String: ");
      for (byte i = 0; i < mfrc522.uid.size; i++) {
        if (mfrc522.uid.uidByte[i] < 0x10) Serial.print("0");
        Serial.print(mfrc522.uid.uidByte[i], HEX);
      }
      Serial.println("");

      // Tipe kartu
      Serial.print("  Tipe: ");
      MFRC522::PICC_Type piccType = mfrc522.PICC_GetType(mfrc522.uid.sak);
      Serial.println(mfrc522.PICC_GetTypeName(piccType));

      // Ukuran UID
      Serial.print("  Ukuran UID: ");
      Serial.print(mfrc522.uid.size);
      Serial.println(" bytes");

      Serial.println("");
      Serial.println("  ✅ RFID BERFUNGSI NORMAL!");
      Serial.println("  Kode utama seharusnya bisa baca kartu ini.");
      Serial.println("");
      Serial.println("------------------------------------------");
      Serial.println("  Tempel kartu lain untuk test lagi...");
      Serial.println("------------------------------------------");
      Serial.println("");

      mfrc522.PICC_HaltA();
      mfrc522.PCD_StopCrypto1();
      delay(1000);
    }
  }
}
