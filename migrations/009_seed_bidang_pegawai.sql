UPDATE bidang
SET nama = CASE id
    WHEN 1 THEN 'Sekretariat'
    WHEN 2 THEN 'litnang'
    WHEN 3 THEN 'praswil'
    WHEN 4 THEN 'sosbud'
    ELSE nama
END
WHERE id IN (1, 2, 3, 4);

INSERT INTO bidang (nama)
SELECT 'pep'
WHERE NOT EXISTS (
    SELECT 1 FROM bidang WHERE nama = 'pep'
);

INSERT IGNORE INTO pegawai (nip, nama, bidang_id, jabatan, email, aktif)
SELECT 'DUMMY-PEG-001', 'Pegawai Dummy Sekretariat', id, 'Pegawai Uji',
       'pegawai.sekretariat@internaldpa.local', 1
FROM bidang WHERE nama = 'Sekretariat';

INSERT IGNORE INTO pegawai (nip, nama, bidang_id, jabatan, email, aktif)
SELECT 'DUMMY-PEG-002', 'Pegawai Dummy Litnang', id, 'Pegawai Uji',
       'pegawai.litnang@internaldpa.local', 1
FROM bidang WHERE nama = 'litnang';

INSERT IGNORE INTO pegawai (nip, nama, bidang_id, jabatan, email, aktif)
SELECT 'DUMMY-PEG-003', 'Pegawai Dummy Praswil', id, 'Pegawai Uji',
       'pegawai.praswil@internaldpa.local', 1
FROM bidang WHERE nama = 'praswil';

INSERT IGNORE INTO pegawai (nip, nama, bidang_id, jabatan, email, aktif)
SELECT 'DUMMY-PEG-004', 'Pegawai Dummy Sosbud', id, 'Pegawai Uji',
       'pegawai.sosbud@internaldpa.local', 1
FROM bidang WHERE nama = 'sosbud';

INSERT IGNORE INTO pegawai (nip, nama, bidang_id, jabatan, email, aktif)
SELECT 'DUMMY-PEG-005', 'Pegawai Dummy PEP', id, 'Pegawai Uji',
       'pegawai.pep@internaldpa.local', 1
FROM bidang WHERE nama = 'pep';
