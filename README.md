# internalDPA

Project PHP native: koneksi database, migrasi schema, dan UI/UX alur admin
untuk penginputan Master DPA dan Master BMD.

## Struktur

```
internalDPA/
├── .env                    # konfigurasi lokal (jangan di-commit)
├── .env.example            # contoh konfigurasi
├── .htaccess               # menolak akses langsung ke .env di Apache
├── assets/css/app.css      # gaya visual portal pemerintahan sederhana
├── auth.php                # proses login/logout
├── bootstrap.php           # loader .env + autoloader App\
├── migrate.php             # CLI runner migrasi
├── migrations/             # file SQL berurutan
├── router.php              # menolak file sensitif di PHP built-in server
├── src/
│   ├── Auth.php            # autentikasi admin berbasis session
│   ├── Database.php        # koneksi PDO + pengecekan health
│   ├── Migrator.php        # eksekutor migration SQL
│   └── Session.php         # flash message + old input
├── view/
│   ├── layout/             # header & footer bersama
│   ├── login.php           # login admin (alur 1.0)
│   ├── dashboard.php       # dashboard admin (alur 1.0)
│   ├── dpa-create.php      # form input Master DPA (alur 1.1)
│   ├── dpa-list.php        # daftar Master DPA
│   ├── bmd-create.php      # form tambah/edit + proses hapus BMD (alur 2.1)
│   ├── bmd-list.php        # daftar BMD: pencarian, pagination, aksi
│   └── health.php          # halaman status aplikasi & database
└── index.php               # redirect ke view/login.php
```

## Migrasi database

Jalankan dari CLI setelah `DB_*` di `.env` diisi:

```powershell
php migrate.php
```

File SQL di `migrations/` dijalankan berurutan berdasarkan nama file. Status
pencatatan ada di tabel `schema_migrations`, sehingga menjalankan ulang perintah
tidak akan menggandakan tabel.

Schema saat ini berisi `bidang`, `users`, `dpa`, `BMD`, `bmd_realisasi`,
`pengajuan`, `persetujuan`, dan `pegawai`. Migrasi `003` dan `004` mengisi akun
admin awal dan beberapa data bidang. Migrasi `005` merevisi Master BMD ke
struktur terbaru. Migrasi `006` mengubah `pemda_id` menjadi `VARCHAR(30)` agar
awalan nol pada kode PEMDA (contoh `01010010012003627`) tidak hilang. Migrasi
`007` membatalkan fitur peta/koordinat: kolom `latitude` dan `longitude` dihapus,
sedangkan `lokasi` disederhanakan menjadi `VARCHAR(255)` teks biasa.

Struktur `BMD`: `id`, `pemda_id`, `kode_bmd`, `nama_barang`, `tahun`, `merk`,
`bahan`, `nomor`, `lokasi`, `nilai_pembelian`, `keterangan`, `bidang_id`,
`pengguna`.

Catatan relasi:
- `bidang_id` diambil dari tabel `bidang` yang sudah ada (dropdown). Tidak dibuat
  FK database karena tipe `bidang.id` adalah BIGINT UNSIGNED sedangkan spesifikasi
  `bidang_id` adalah INT.
- `pemda_id` bukan FK dan tidak ada tabel referensi PEMDA. Tidak dibuat tabel/FK baru.
- Relasi `bmd_realisasi.bmd_id -> BMD.id` tetap dipertahankan dengan `ON DELETE RESTRICT`.

## Menjalankan

```powershell
cd D:\xampp\htdocs\internalDPA
php -S localhost:8000 -t . router.php
```

Buka `http://localhost:8000/` (redirect ke login). Halaman kesehatan tetap
bisa dibuka langsung di `http://localhost:8000/view/health.php`.

### Akun awal

| Email | Password |
|---|---|
| `admin@internaldpa.local` | `admin123` |

## Alur UI yang tersedia

- **1.0 Admin** — login dan masuk dashboard.
- **1.1 Admin** — input data DPA termasuk kode yang tertera, tersimpan di D1 Master DPA.
- **2.1 Admin** — input data BMD termasuk bidang pemiliknya, tersimpan di D2 Master BMD.
- **Master BMD** — tabel dengan pencarian, pagination, tambah, edit, hapus, dan
  konfirmasi hapus. Kolom mengikuti struktur tabel `BMD` terbaru.

Tampilan dibuat sederhana ala portal pemerintahan: header biru tua dengan aksen
merah, kartu menu, tabel data, dan form tanpa framework frontend.

## Konfigurasi

Salin `.env.example` menjadi `.env`, lalu ubah nilai koneksi:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=internal_dpa
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

Environment variable dari sistem lebih prioritas daripada nilai di `.env`.

Health check tetap bisa dibuka saat database mati: status `down` dan kode respons
`503` akan ditampilkan beserta pesan errornya. Kata sandi tidak pernah ditampilkan.
