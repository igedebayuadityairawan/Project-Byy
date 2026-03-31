#include <HTTPClient.h>
#include <LiquidCrystal_I2C.h>
#include <MFRC522.h>
#include <SPI.h>
#include <WiFi.h>
#include <Wire.h>
#include <time.h>

/* ===== Struct untuk parse response server ===== */
typedef struct {
  bool success;
  String nama;
  String sesi;
} ServerResponse;

/* ===== PIN RFID RC522 ===== */
#define SS_PIN 5
#define RST_PIN 27 // Pindah dari 22 ke 27 (GPIO 22 dipakai I2C SCL)

/* ===== PIN BUZZER & LED ===== */
#define BUZZER_PIN 4
#define ON_Board_LED 2

/* ===== PIN LCD I2C ===== */
// SDA = GPIO 21 (default I2C ESP32)
// SCL = GPIO 22 (default I2C ESP32)
// VCC = VIN (5V)
// GND = GND

/* ===== RFID ===== */
MFRC522 mfrc522(SS_PIN, RST_PIN);

/* ===== LCD I2C 16x2 ===== */
// Alamat I2C biasanya 0x27 atau 0x3F
LiquidCrystal_I2C lcd(0x27, 16, 2);

/* ===== WIFI ===== */
const char *ssid = "smthlikeyou";
const char *password = "12345678910";

/* API KEY HARUS SAMA DENGAN PHP */
const char *apiKey = "ESP32_ABSENSI_2026";

/* URL SERVER */
const char *serverName = "http://10.95.182.75/NodeMCU_RC522_Mysql/getUID.php";

/* ===== NTP CONFIG ===== */
const char *ntpServer = "pool.ntp.org";
const long gmtOffset_sec = 8 * 3600; // UTC+8 (WITA)
const int daylightOffset_sec = 0;

/* ===== VARIABEL ===== */
int readsuccess;
byte readcard[4];
char str[32] = "";
String StrUID;

/* ===== Waktu terakhir update LCD idle ===== */
unsigned long lastIdleUpdate = 0;

/* ===== Custom Character: Centang ===== */
byte checkMark[8] = {0b00000, 0b00001, 0b00011, 0b10110,
                     0b11100, 0b01000, 0b00000, 0b00000};

/* ===== Custom Character: Silang ===== */
byte crossMark[8] = {0b00000, 0b10001, 0b01010, 0b00100,
                     0b01010, 0b10001, 0b00000, 0b00000};

/* ===== Custom Character: Jam ===== */
byte clockChar[8] = {0b00000, 0b01110, 0b10101, 0b10111,
                     0b10001, 0b01110, 0b00000, 0b00000};

/* ========================================
   BUZZER FUNCTIONS (PWM Tone - Lebih Keras!)
   Frekuensi 2700Hz = resonansi umum buzzer
   Compatible dengan ESP32 Arduino Core 3.x
   ======================================== */

#define BUZZER_FREQ 2700    // Hz - frekuensi resonansi buzzer
#define BUZZER_RESOLUTION 8 // 8-bit resolution (0-255)
#define BUZZER_VOLUME 128   // 50% duty cycle = volume maksimal

void buzzerOn() {
  ledcAttach(BUZZER_PIN, BUZZER_FREQ, BUZZER_RESOLUTION);
  ledcWrite(BUZZER_PIN, BUZZER_VOLUME);
}

void buzzerOff() {
  ledcWrite(BUZZER_PIN, 0);
  ledcDetach(BUZZER_PIN);
}

void beepSuccess() {
  buzzerOn();
  delay(150);
  buzzerOff();
}

void beepError() {
  for (int i = 0; i < 3; i++) {
    buzzerOn();
    delay(150);
    buzzerOff();
    delay(100);
  }
}

void beepLong() {
  buzzerOn();
  delay(700);
  buzzerOff();
}

/* ========================================
   WAKTU / SESI HELPER FUNCTIONS
   ======================================== */

// Mendapatkan sesi berdasarkan jam
String getSesi(int hour) {
  if (hour >= 6 && hour < 12)
    return "Pagi";
  if (hour >= 12 && hour < 15)
    return "Siang";
  if (hour >= 15 && hour < 18)
    return "Sore";
  return "Malam";
}

// Mendapatkan greeting berdasarkan sesi
String getGreeting(String sesi) {
  if (sesi == "Pagi")
    return "Selamat Pagi!";
  if (sesi == "Siang")
    return "Selamat Siang!";
  if (sesi == "Sore")
    return "Selamat Sore!";
  return "Selamat Malam!";
}

// Mendapatkan jam:menit sebagai string
String getTimeStr() {
  struct tm timeinfo;
  if (!getLocalTime(&timeinfo)) {
    return "--:--";
  }
  char buf[6];
  sprintf(buf, "%02d:%02d", timeinfo.tm_hour, timeinfo.tm_min);
  return String(buf);
}

// Mendapatkan jam saat ini
int getCurrentHour() {
  struct tm timeinfo;
  if (!getLocalTime(&timeinfo)) {
    return 12; // default siang jika gagal
  }
  return timeinfo.tm_hour;
}

/* ========================================
   LCD HELPER FUNCTIONS
   ======================================== */

void lcdShowWelcome() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("  RFID ABSENSI  ");
  lcd.setCursor(0, 1);

  // Tampilkan jam + sesi
  String timeStr = getTimeStr();
  int hour = getCurrentHour();
  String sesi = getSesi(hour);

  // Format: "Tap.. 13:26 Siang"
  String line2 = "Tap.. " + timeStr + " " + sesi;

  // Potong jika lebih dari 16 karakter
  if (line2.length() > 16) {
    line2 = line2.substring(0, 16);
  }
  lcd.print(line2);
}

void lcdShowConnecting() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Connecting WiFi");
  lcd.setCursor(0, 1);
  lcd.print("Mohon tunggu...");
}

void lcdShowConnected() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("WiFi Connected!");
  lcd.setCursor(0, 1);
  lcd.print(WiFi.localIP().toString());
}

void lcdShowNTPSync() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Sync Waktu NTP");
  lcd.setCursor(0, 1);
  lcd.print("Mohon tunggu...");
}

void lcdShowNTPOK() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.write(0); // Centang
  lcd.print(" Waktu Sinkron!");
  lcd.setCursor(0, 1);

  String timeStr = getTimeStr();
  int hour = getCurrentHour();
  String sesi = getSesi(hour);
  lcd.print(timeStr + " - " + sesi);
}

void lcdShowScanning(String uid) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("UID:");
  lcd.setCursor(4, 0);
  lcd.print(uid);
  lcd.setCursor(0, 1);
  lcd.print("Mengirim data...");
}

void lcdShowSuccess(String nama, String sesi) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.write(0); // Centang

  // Baris 1: greeting sesuai sesi (max 15 char setelah centang)
  String greeting = getGreeting(sesi);
  if (greeting.length() > 15) {
    greeting = greeting.substring(0, 15);
  }
  lcd.print(" " + greeting);

  // Baris 2: Nama mahasiswa (max 16 char)
  lcd.setCursor(0, 1);
  if (nama.length() > 16) {
    nama = nama.substring(0, 16);
  }
  lcd.print(nama);
}

void lcdShowAbsenInfo(String sesi, String uid) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.write(0); // Centang
  lcd.print(" Absen " + sesi + " OK");
  lcd.setCursor(0, 1);
  lcd.print("UID:");
  lcd.print(uid.substring(0, 11));
}

void lcdShowError() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.write(1); // Silang
  lcd.print(" TAP GAGAL!");
  lcd.setCursor(0, 1);
  lcd.print("Server Error!");
}

void lcdShowNotRegistered(String uid) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.write(1); // Silang
  lcd.print(" Blm Terdaftar");
  lcd.setCursor(0, 1);
  lcd.print("UID:");
  lcd.print(uid.substring(0, 11));
}

void lcdShowNoWifi() {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.write(1); // Silang
  lcd.print(" WiFi PUTUS!");
  lcd.setCursor(0, 1);
  lcd.print("Cek koneksi...");
}

/* ========================================
   PARSE SERVER RESPONSE
   Format: "OK|NamaMahasiswa|Sesi"
   ======================================== */

ServerResponse parseResponse(String payload) {
  ServerResponse resp;
  resp.success = false;
  resp.nama = "";
  resp.sesi = "";

  if (payload.startsWith("OK")) {
    resp.success = true;

    // Parse "OK|Nama|Sesi"
    int firstPipe = payload.indexOf('|');
    if (firstPipe > 0) {
      int secondPipe = payload.indexOf('|', firstPipe + 1);
      if (secondPipe > 0) {
        resp.nama = payload.substring(firstPipe + 1, secondPipe);
        resp.sesi = payload.substring(secondPipe + 1);
        resp.sesi.trim();
      }
    }
  }

  return resp;
}

/* ========================================
   SETUP
   ======================================== */
void setup() {
  Serial.begin(115200);

  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);

  pinMode(ON_Board_LED, OUTPUT);
  digitalWrite(ON_Board_LED, HIGH);

  /* --- Inisialisasi LCD I2C --- */
  Wire.begin(21, 22); // SDA=21, SCL=22
  lcd.init();
  lcd.backlight();
  lcd.createChar(0, checkMark);
  lcd.createChar(1, crossMark);
  lcd.createChar(2, clockChar);

  lcdShowConnecting();

  SPI.begin();
  mfrc522.PCD_Init();
  delay(500);

  WiFi.begin(ssid, password);
  Serial.println("");
  Serial.print("Connecting");

  int dotCount = 0;
  while (WiFi.status() != WL_CONNECTED) {
    Serial.print(".");
    lcd.setCursor(dotCount % 16, 1);
    lcd.print(".");
    dotCount++;
    digitalWrite(ON_Board_LED, LOW);
    delay(250);
    digitalWrite(ON_Board_LED, HIGH);
    delay(250);
  }

  digitalWrite(ON_Board_LED, HIGH);

  Serial.println("");
  Serial.print("Successfully connected to : ");
  Serial.println(ssid);
  Serial.print("IP address: ");
  Serial.println(WiFi.localIP());

  lcdShowConnected();
  beepSuccess();
  delay(1500);

  /* --- Sinkronisasi NTP --- */
  lcdShowNTPSync();
  Serial.println("Syncing NTP...");
  configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);

  // Tunggu waktu tersinkronisasi (max 10 detik)
  struct tm timeinfo;
  int ntpRetry = 0;
  while (!getLocalTime(&timeinfo) && ntpRetry < 20) {
    delay(500);
    ntpRetry++;
    Serial.print(".");
  }

  if (getLocalTime(&timeinfo)) {
    Serial.println("\nNTP Synced!");
    Serial.printf("Waktu: %02d:%02d:%02d\n", timeinfo.tm_hour, timeinfo.tm_min,
                  timeinfo.tm_sec);
    lcdShowNTPOK();
    beepSuccess();
  } else {
    Serial.println("\nNTP Gagal! Menggunakan waktu server PHP.");
    lcd.clear();
    lcd.setCursor(0, 0);
    lcd.write(1);
    lcd.print(" NTP Gagal!");
    lcd.setCursor(0, 1);
    lcd.print("Pakai jam server");
  }
  delay(2000);

  lcdShowWelcome();

  Serial.println("Please tag a card or keychain to see the UID !");
  Serial.println("");
}

/* ========================================
   LOOP
   ======================================== */
void loop() {

  // Update jam di LCD setiap 30 detik (saat idle)
  if (millis() - lastIdleUpdate > 30000) {
    lcdShowWelcome();
    lastIdleUpdate = millis();
  }

  readsuccess = getid();

  if (readsuccess) {
    digitalWrite(ON_Board_LED, LOW);
    beepSuccess();
    lastIdleUpdate = millis(); // Reset idle timer

    lcdShowScanning(StrUID);

    if (WiFi.status() == WL_CONNECTED) {

      HTTPClient http;
      String UIDresultSend = StrUID;

      String postData =
          "apikey=" + String(apiKey) + "&UIDresult=" + UIDresultSend;

      http.begin(serverName);
      http.addHeader("Content-Type", "application/x-www-form-urlencoded");

      int httpCode = http.POST(postData);
      String payload = http.getString();

      Serial.print("THE UID OF THE SCANNED CARD IS : ");
      Serial.println(UIDresultSend);
      Serial.print("HTTP Response code: ");
      Serial.println(httpCode);
      Serial.print("Server response: ");
      Serial.println(payload);

      http.end();

      if (httpCode == 200 && payload.startsWith("OK")) {
        // Parse response: OK|Nama|Sesi
        ServerResponse resp = parseResponse(payload);

        Serial.println(">> Berhasil terkirim!");
        Serial.println("   Nama: " + resp.nama);
        Serial.println("   Sesi: " + resp.sesi);

        // Tampilkan greeting + nama di LCD (2 detik)
        lcdShowSuccess(resp.nama, resp.sesi);
        delay(2000);

        // Tampilkan info absen sesi + UID (2 detik)
        lcdShowAbsenInfo(resp.sesi, UIDresultSend);

        if (resp.nama == "UNKNOWN") {
          // Kartu belum terdaftar - beep warning
          beepError();
          lcdShowNotRegistered(UIDresultSend);
        }

      } else {
        Serial.println(">> GAGAL kirim ke server!");
        lcdShowError();
        beepError();
      }

    } else {
      Serial.println("WiFi Disconnected");
      lcdShowNoWifi();
      beepLong();
    }

    digitalWrite(ON_Board_LED, HIGH);
    delay(2000);          // Tampilkan hasil selama 2 detik
    lcdShowWelcome();     // Kembali ke layar utama
    lastIdleUpdate = millis();
  }
}

int getid() {
  if (!mfrc522.PICC_IsNewCardPresent()) {
    return 0;
  }
  if (!mfrc522.PICC_ReadCardSerial()) {
    return 0;
  }

  for (int i = 0; i < 4; i++) {
    readcard[i] = mfrc522.uid.uidByte[i];
    array_to_string(readcard, 4, str);
    StrUID = str;
  }

  mfrc522.PICC_HaltA();
  return 1;
}

void array_to_string(byte array[], unsigned int len, char buffer[]) {
  for (unsigned int i = 0; i < len; i++) {
    byte nib1 = (array[i] >> 4) & 0x0F;
    byte nib2 = (array[i] >> 0) & 0x0F;
    buffer[i * 2 + 0] = nib1 < 0xA ? '0' + nib1 : 'A' + nib1 - 0xA;
    buffer[i * 2 + 1] = nib2 < 0xA ? '0' + nib2 : 'A' + nib2 - 0xA;
  }
  buffer[len * 2] = '\0';
}