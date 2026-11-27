-- Revisi lanjutan Master BMD:
-- 1. pemda_id bukan FK, hanya kode/id berisi angka dengan leading zero.
--    Tipe diubah dari INT ke VARCHAR(30) agar awalan nol tidak hilang.
-- 2. lokasi tetap TEXT, ditambah koordinat hasil input manual / Google Maps.

ALTER TABLE BMD
    MODIFY pemda_id VARCHAR(30) NOT NULL,
    ADD COLUMN latitude DECIMAL(10, 8) NULL AFTER lokasi,
    ADD COLUMN longitude DECIMAL(11, 8) NULL AFTER latitude;
