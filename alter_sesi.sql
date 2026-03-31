-- =============================================
-- ALTER TABLE: Tambah kolom sesi ke log_absensi
-- Jalankan query ini di phpMyAdmin
-- =============================================

ALTER TABLE log_absensi ADD COLUMN sesi VARCHAR(10) DEFAULT 'Pagi' AFTER waktu;

-- Update data lama berdasarkan jam
UPDATE log_absensi SET sesi = CASE
    WHEN HOUR(waktu) >= 6  AND HOUR(waktu) < 12 THEN 'Pagi'
    WHEN HOUR(waktu) >= 12 AND HOUR(waktu) < 15 THEN 'Siang'
    WHEN HOUR(waktu) >= 15 AND HOUR(waktu) < 18 THEN 'Sore'
    ELSE 'Malam'
END;
