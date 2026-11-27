-- Schema awal internalDPA.
-- Disusun dari data store & alur DFD Level 0/1 pada board Figma:
--   D1 Master DPA, D2 Master BMD, Master Bidang,
--   peran Admin / Bidang / Verifikator 1 / Verifikator 2 / Acceptor,
--   serta alur persetujuan dan update status.

-- ---------------------------------------------------------------------
-- Master bidang (referensi untuk DPA, BMD, dan user bidang)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bidang (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(50) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bidang_kode (kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Pengguna / peran sesuai DFD
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'bidang', 'verifikator_pertama', 'verifikator_kedua', 'acceptor') NOT NULL,
    bidang_id BIGINT UNSIGNED NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_bidang (bidang_id),
    CONSTRAINT fk_users_bidang FOREIGN KEY (bidang_id)
        REFERENCES bidang (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- D1 Master DPA
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS dpa (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(50) NOT NULL,
    nama VARCHAR(255) NOT NULL,
    tahun YEAR NOT NULL,
    bidang_id BIGINT UNSIGNED NOT NULL,
    anggaran DECIMAL(18, 2) NOT NULL DEFAULT 0.00,
    status ENUM('draft', 'menunggu_verifikasi_pertama', 'menunggu_verifikasi_kedua', 'menunggu_acceptor', 'disetujui', 'ditolak')
        NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dpa_kode (kode),
    KEY idx_dpa_bidang (bidang_id),
    KEY idx_dpa_status (status),
    KEY idx_dpa_tahun (tahun),
    CONSTRAINT fk_dpa_bidang FOREIGN KEY (bidang_id)
        REFERENCES bidang (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_dpa_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- D2 Master BMD
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bmd (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(50) NOT NULL,
    nama VARCHAR(255) NOT NULL,
    bidang_id BIGINT UNSIGNED NOT NULL,
    dpa_id BIGINT UNSIGNED NULL,
    kondisi ENUM('baik', 'rusak_ringan', 'rusak_berat') NOT NULL DEFAULT 'baik',
    status ENUM('draft', 'menunggu_verifikasi_pertama', 'menunggu_verifikasi_kedua', 'menunggu_acceptor', 'disetujui', 'ditolak')
        NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bmd_kode (kode),
    KEY idx_bmd_bidang (bidang_id),
    KEY idx_bmd_dpa (dpa_id),
    KEY idx_bmd_status (status),
    CONSTRAINT fk_bmd_bidang FOREIGN KEY (bidang_id)
        REFERENCES bidang (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_bmd_dpa FOREIGN KEY (dpa_id)
        REFERENCES dpa (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_bmd_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Realisasi anggaran / kegiatan BMD (4.1 Role bidang pada DFD Level 1)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bmd_realisasi (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bmd_id BIGINT UNSIGNED NOT NULL,
    bidang_id BIGINT UNSIGNED NOT NULL,
    kegiatan VARCHAR(255) NOT NULL,
    sub_kegiatan VARCHAR(255) NULL,
    tahun YEAR NOT NULL,
    anggaran DECIMAL(18, 2) NOT NULL DEFAULT 0.00,
    realisasi DECIMAL(18, 2) NOT NULL DEFAULT 0.00,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_realisasi_bmd (bmd_id),
    KEY idx_realisasi_bidang (bidang_id),
    KEY idx_realisasi_tahun (tahun),
    CONSTRAINT fk_realisasi_bmd FOREIGN KEY (bmd_id)
        REFERENCES bmd (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_realisasi_bidang FOREIGN KEY (bidang_id)
        REFERENCES bidang (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_realisasi_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Pengajuan yang melalui alur verifikasi & acceptor
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengajuan (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nomor VARCHAR(50) NOT NULL,
    jenis ENUM('dpa', 'bmd', 'pemeliharaan', 'realisasi') NOT NULL,
    ref_id BIGINT UNSIGNED NOT NULL,
    bidang_id BIGINT UNSIGNED NOT NULL,
    submitted_by BIGINT UNSIGNED NOT NULL,
    status ENUM('draft', 'menunggu_verifikasi_pertama', 'menunggu_verifikasi_kedua', 'menunggu_acceptor', 'disetujui', 'ditolak')
        NOT NULL DEFAULT 'draft',
    keterangan TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pengajuan_nomor (nomor),
    KEY idx_pengajuan_jenis_ref (jenis, ref_id),
    KEY idx_pengajuan_bidang (bidang_id),
    KEY idx_pengajuan_status (status),
    CONSTRAINT fk_pengajuan_bidang FOREIGN KEY (bidang_id)
        REFERENCES bidang (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pengajuan_submitter FOREIGN KEY (submitted_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Keputusan verifikator pertama/kedua dan acceptor (termasuk yes/no)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS persetujuan (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_id BIGINT UNSIGNED NOT NULL,
    approver_id BIGINT UNSIGNED NOT NULL,
    tahap ENUM('verifikator_pertama', 'verifikator_kedua', 'acceptor') NOT NULL,
    keputusan ENUM('setuju', 'tolak') NOT NULL,
    catatan TEXT NULL,
    decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persetujuan_tahap (pengajuan_id, tahap),
    KEY idx_persetujuan_approver (approver_id),
    CONSTRAINT fk_persetujuan_pengajuan FOREIGN KEY (pengajuan_id)
        REFERENCES pengajuan (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_persetujuan_approver FOREIGN KEY (approver_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
