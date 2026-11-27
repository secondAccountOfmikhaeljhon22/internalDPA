-- Fitur Google Maps/koordinat dibatalkan.
-- Kolom lokasi cukup berupa teks VARCHAR biasa.

ALTER TABLE BMD
    DROP COLUMN latitude,
    DROP COLUMN longitude,
    MODIFY lokasi VARCHAR(255) NULL DEFAULT NULL;
