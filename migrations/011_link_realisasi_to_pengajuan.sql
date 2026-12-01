ALTER TABLE bmd_realisasi
    ADD COLUMN pengajuan_id BIGINT UNSIGNED NULL AFTER bmd_id,
    ADD KEY idx_realisasi_pengajuan (pengajuan_id),
    ADD CONSTRAINT fk_realisasi_pengajuan
        FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id)
        ON DELETE SET NULL ON UPDATE CASCADE;
