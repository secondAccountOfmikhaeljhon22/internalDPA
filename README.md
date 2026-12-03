# internalDPA

Project PHP native: koneksi database dan alur pengelolaan Master DPA, Master
BMD, pengajuan Bidang, serta persetujuan berjenjang.

## Struktur

```
internalDPA/
├── .env                    # konfigurasi lokal (jangan di-commit)
├── .env.example            # contoh konfigurasi
├── .htaccess               # menolak akses langsung ke .env di Apache
├── assets/css/app.css      # tema custom di atas Bootstrap 5
├── auth.php                # proses login/logout
├── bootstrap.php           # loader .env + autoloader App\
├── migrate.php             # CLI runner migrasi
├── migrations/             # file SQL berurutan
├── router.php              # menolak file sensitif di PHP built-in server
├── src/
│   ├── Auth.php            # autentikasi dan konteks session pengguna
│   ├── Guard/
│   │   └── AccessGuard.php # guard akses berbasis role dan keterkaitan akun
│   ├── Database.php        # koneksi PDO + pengecekan health
│   ├── Migrator.php        # eksekutor migration SQL
│   ├── SpreadsheetImporter.php # pembaca workbook Excel
│   ├── DataImportService.php # validasi dan penyimpanan import BMD/DPA
│   └── Session.php         # flash message + old input
├── view/
│   ├── layout/             # header & footer bersama
│   ├── login.php           # login seluruh peran
│   ├── dashboard.php       # dashboard admin (alur 1.0)
│   ├── dashboard-bidang.php # dashboard Bidang dan status pengajuan
│   ├── dashboard-approval.php # antrean verifikator dan acceptor
│   ├── approval-review.php # tinjau dan putuskan pengajuan
│   ├── realisasi-list.php  # daftar realisasi yang sudah disetujui
│   ├── export-data.php     # pratinjau dataset dan ekspor workbook Excel
│   ├── import-data.php     # pratinjau isi lembar workbook .xls/.xlsx
│   ├── import-create.php   # pratinjau dan konfirmasi import BMD/DPA
│   ├── dpa-create.php      # form input Master DPA (alur 1.1)
│   ├── dpa-list.php        # daftar Master DPA
│   ├── bmd-create.php      # form tambah/edit + proses hapus BMD (alur 2.1)
│   ├── bmd-list.php        # daftar BMD: pencarian, pagination, aksi
│   └── health.php          # halaman status aplikasi & database
├── samples/
│   └── import-bmd-demo.xlsx # workbook contoh untuk uji import BMD
└── index.php               # redirect ke view/login.php
```

Halaman yang memerlukan otorisasi memanggil `AccessGuard::requireAdmin()`,
`AccessGuard::requireBidang()`, atau `AccessGuard::requireRoles()` setelah
bootstrap. Guard menolak akses yang tidak sesuai dan mengembalikan konteks
pengguna yang sudah lolos pemeriksaan untuk dipakai halaman.

Bootstrap 5.3.9 dimuat dari jsDelivr pada layout bersama; koneksi internet
diperlukan agar stylesheet Bootstrap tersedia. Tema lokal tetap dimuat setelah
Bootstrap untuk mempertahankan identitas visual aplikasi.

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
Migrasi `008` menghapus kolom `kode` dari tabel `bidang`; relasi tetap menggunakan
`bidang.id`. Migrasi `009` mengganti nama bidang menjadi Sekretariat, litnang,
praswil, sosbud, dan pep serta mengisi pegawai dummy untuk masing-masing bidang.
Migrasi `010` menghubungkan setiap akun selain Admin/Superadmin ke satu pegawai.
Migrasi `011` mengaitkan realisasi dengan pengajuan pemeliharaan yang mendahuluinya.

Struktur `BMD`: `id`, `pemda_id`, `kode_bmd`, `nama_barang`, `tahun`, `merk`,
`bahan`, `nomor`, `lokasi`, `nilai_pembelian`, `keterangan`, `bidang_id`,
`pengguna`.

Catatan relasi:
- `bidang_id` diambil dari tabel `bidang` yang sudah ada (dropdown). Tidak dibuat
  FK database karena tipe `bidang.id` adalah BIGINT UNSIGNED sedangkan spesifikasi
  `bidang_id` adalah INT.
- `pemda_id` bukan FK dan tidak ada tabel referensi PEMDA. Tidak dibuat tabel/FK baru.
- Relasi `bmd_realisasi.bmd_id -> BMD.id` tetap dipertahankan dengan `ON DELETE RESTRICT`.
- Relasi `bmd_realisasi.pengajuan_id -> pengajuan.id` menghubungkan realisasi ke
  pengajuan pemeliharaan; penghapusan pengajuan melepas tautan ini (`ON DELETE SET NULL`).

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
- **3.0/3.1 Bidang** — akun Bidang masuk ke dashboard dan mengajukan pemeliharaan
  atas BMD milik bidangnya; data tersimpan di `pengajuan` sebagai `pemeliharaan`.
- **4.0/4.1 Bidang** — setelah pengajuan tersimpan, akun diarahkan ke input
  realisasi untuk pengajuan dan BMD yang sama. Data tersimpan di `bmd_realisasi`
  dan tertaut ke pengajuan tersebut. Sub-kegiatan dipilih dari kode DPA bidang
  yang sama melalui dropdown yang dapat dicari; kode DPA disimpan sebagai nilai
  sub-kegiatan.
- **Akun Pengguna** — Admin/Superadmin dapat membuat akun Bidang, Verifikator 1,
  Verifikator 2, dan Acceptor untuk pegawai aktif yang memiliki email. Email
  login mengikuti data pegawai.
- **Master BMD** — tabel dengan pencarian, pagination, tambah, edit, hapus, dan
  konfirmasi hapus. Pencarian mendukung kode/nama barang dan jumlah data per
  halaman dimulai dari 5, 10, atau 20. Saat ukuran aktif sudah mencakup data,
  pilihan berikutnya ditambahkan bertahap dengan kenaikan 10 data.
  Kolom mengikuti struktur tabel `BMD` terbaru.

- **Persetujuan (DFD 5.0–7.0)** — Setelah Bidang menyimpan realisasi, pengajuan
  masuk ke antrean Verifikator 1, kemudian Verifikator 2, lalu Acceptor. Setiap
  tahap dapat menyetujui atau menolak; penolakan mewajibkan catatan dan
  menghentikan alur. Status, petugas, waktu, keputusan, dan catatan tersimpan
  pada `pengajuan` dan `persetujuan`.
- **Realisasi Disetujui** — Bidang melihat realisasi yang disetujui untuk
  bidangnya; Admin dan Superadmin dapat melihat semua bidang. Data ditampilkan
  setelah status pengajuan menjadi `disetujui`, dengan pilihan jumlah data
  bertahap (5, 10, 20, lalu naik 10 saat halaman aktif mencakup semua data) dan
  navigasi halaman dinamis.
- **Export Data** — Admin/Superadmin dapat melihat pratinjau tabel untuk
  dataset Bidang, DPA, BMD, Realisasi, Pengajuan, Persetujuan, dan alur
  pengajuan disetujui, lalu mengunduh seluruh dataset tersebut sebagai lembar
  terpisah dalam satu file
  Excel (.xls). Kolom ID internal disembunyikan dari pratinjau aplikasi, tetapi
  tetap disertakan dalam file Excel. Filter waktu mendukung semua data (default),
  hari ini, satu minggu, satu bulan, dan rentang custom; filter diterapkan pada
  pratinjau dan file unduhan. Laporan Alur Pengajuan Disetujui merangkum data
  pengajuan, realisasi, serta nama, keputusan, waktu, dan catatan Verifikator 1,
  Verifikator 2, dan Acceptor. Master BMD tidak memiliki tanggal pencatatan,
  sehingga selalu menampilkan semua data. Lembar dataset besar dibagi otomatis
  sesuai batas baris Excel.
- **Import Data** — Admin/Superadmin dapat membaca workbook .xlsx dan file
  Excel XML .xls hasil ekspor aplikasi. Import BMD dan DPA memvalidasi setiap
  baris, referensi Bidang, serta duplikasi kode sebelum konfirmasi. Penyimpanan
  dilakukan atomik; jika ada kode BMD/DPA yang sudah dipakai, seluruh import
  dibatalkan. Akun User belum diaktifkan karena alur password impor belum
  ditentukan. Workbook contoh BMD tersedia di `samples/import-bmd-demo.xlsx`.
  Mode pratinjau workbook tetap tidak mengubah database.

Tampilan dibuat sederhana ala portal pemerintahan: header biru tua dengan aksen
merah, kartu menu, tabel data, dan form tanpa framework frontend.

## Konfigurasi

Salin `.env.example` menjadi `.env`, lalu ubah nilai koneksi:

```ini
DB_HOST=localhost
DB_PORT=3306
DB_NAME=internal_dpa
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

Environment variable dari sistem lebih prioritas daripada nilai di `.env`.

Gunakan `localhost`, bukan `127.0.0.1`, jika WSL aktif di mesin ini. Port `127.0.0.1:3306`
bisa ditempati `wslrelay.exe` yang meneruskan ke MySQL WSL dengan kredensial berbeda,
sehingga koneksi ke database XAMPP menghasilkan `Access denied for user 'root'`.

Health check tetap bisa dibuka saat database mati: status `down` dan kode respons
`503` akan ditampilkan beserta pesan errornya. Kata sandi tidak pernah ditampilkan.
