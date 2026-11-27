-- Akun admin awal untuk alur 1.0 / 1.1 / 2.1 (login dashboard).
-- Password default: admin123 (disarankan diganti setelah login pertama).

INSERT IGNORE INTO users (nama, email, password_hash, role, aktif)
VALUES (
    'Administrator',
    'admin@internaldpa.local',
    '$2y$12$MZ/ZfEhMzQtEL0Lqtycy9u4U1XDapN1xmyI2OM1p4EgqEtloQTTcy',
    'admin',
    1
);
