ALTER TABLE users
    MODIFY role ENUM(
        'admin',
        'superadmin',
        'bidang',
        'verifikator_pertama',
        'verifikator_kedua',
        'acceptor'
    ) NOT NULL,
    DROP FOREIGN KEY fk_users_bidang,
    DROP INDEX idx_users_bidang,
    DROP COLUMN bidang_id,
    ADD COLUMN pegawai_id BIGINT UNSIGNED NULL AFTER id,
    ADD UNIQUE KEY uq_users_pegawai (pegawai_id),
    ADD CONSTRAINT fk_users_pegawai
        FOREIGN KEY (pegawai_id) REFERENCES pegawai (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    ADD CONSTRAINT chk_users_pegawai_relation CHECK (
        (role IN ('admin', 'superadmin') AND pegawai_id IS NULL)
        OR (role NOT IN ('admin', 'superadmin') AND pegawai_id IS NOT NULL)
    );
