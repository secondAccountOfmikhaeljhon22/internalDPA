-- Revisi Master BMD sesuai struktur tabel terbaru.
-- Tabel lama `bmd` diganti menjadi `BMD` dengan kolom yang ditentukan.
-- Relasi yang masih sah dipertahankan: bmd_realisasi.bmd_id -> BMD.id.
-- Tidak ada tabel `pemda`, sehingga pemda_id disimpan sebagai INT tanpa FK.

SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE bmd_realisasi DROP FOREIGN KEY fk_realisasi_bmd;

DROP TABLE IF EXISTS BMD;

CREATE TABLE BMD (
    id INT NOT NULL AUTO_INCREMENT,
    pemda_id INT NOT NULL,
    kode_bmd VARCHAR(100) NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    tahun YEAR NOT NULL,
    merk VARCHAR(100) NOT NULL DEFAULT '',
    bahan VARCHAR(50) NOT NULL DEFAULT '',
    nomor INT NOT NULL DEFAULT 0,
    lokasi TEXT NULL,
    nilai_pembelian NUMERIC(18, 2) NOT NULL DEFAULT 0.00,
    keterangan VARCHAR(150) NOT NULL DEFAULT '',
    bidang_id INT NOT NULL,
    pengguna VARCHAR(150) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uq_bmd_kode_bmd (kode_bmd),
    KEY idx_bmd_pemda (pemda_id),
    KEY idx_bmd_bidang (bidang_id),
    KEY idx_bmd_tahun (tahun)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE bmd_realisasi MODIFY bmd_id INT NOT NULL;

ALTER TABLE bmd_realisasi
    ADD CONSTRAINT fk_realisasi_bmd
    FOREIGN KEY (bmd_id) REFERENCES BMD (id) ON DELETE RESTRICT ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
