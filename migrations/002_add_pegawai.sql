-- Tambahan sesuai permintaan: tabel pegawai.
-- Tabel bidang sudah dibuat di 001_initial_schema.sql.

CREATE TABLE IF NOT EXISTS pegawai (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nip VARCHAR(30) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    bidang_id BIGINT UNSIGNED NULL,
    jabatan VARCHAR(100) NULL,
    email VARCHAR(190) NULL,
    telepon VARCHAR(30) NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pegawai_nip (nip),
    UNIQUE KEY uq_pegawai_email (email),
    KEY idx_pegawai_bidang (bidang_id),
    CONSTRAINT fk_pegawai_bidang FOREIGN KEY (bidang_id)
        REFERENCES bidang (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
