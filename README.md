# Music Slider

Aplikasi pemutar musik berbasis web dengan tampilan **slider coverflow horizontal**, pemutar audio lengkap, dan **lirik LRC yang tersinkronisasi** dengan lagu. Semua konten (lagu, gambar, cover, lirik, link Spotify) dikelola melalui panel admin [Filament](https://filamentphp.com) tanpa perlu menyentuh kode.

Dibangun dengan **Laravel 13**, **Filament 5**, **Tailwind CSS 4**, dan **Vite 8**.

---

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Instalasi](#instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Mengelola Konten](#mengelola-konten)
- [Format Lirik (LRC)](#format-lirik-lrc)
- [Kontrol Pemutar](#kontrol-pemutar)
- [Struktur Proyek](#struktur-proyek)
- [Skema Data](#skema-data)
- [Rute](#rute)
- [Konfigurasi Penting](#konfigurasi-penting)
- [Testing & Format Kode](#testing--format-kode)
- [Troubleshooting](#troubleshooting)
- [Lisensi & Kredit](#lisensi--kredit)

---

## Fitur

### Halaman Publik (`/`)

- **Slider coverflow** — slide aktif di tengah, slide lain miring dan memudar ke samping; jumlah slide yang terlihat menyesuaikan lebar layar.
- **Pemutar audio** — play/pause, lagu sebelumnya/berikutnya, progress bar yang bisa diklik/digeser, dan kontrol volume.
- **Transisi mulus** — fade in/out saat berpindah lagu, volume di-fade agar tidak ada hentakan.
- **Lirik LRC tersinkronisasi** — baris aktif disorot dan di-scroll otomatis; klik baris lirik untuk melompat ke waktunya.
- **Streaming audio dengan HTTP Range** — progress bar dan lirik bisa melompat ke waktu mana pun (seek), termasuk saat memakai `php artisan serve`.
- **Responsif & aksesibel** — dukungan swipe/drag, trackpad horizontal, navigasi keyboard, ARIA label, serta menghormati `prefers-reduced-motion`.
- **Media Session API** — metadata lagu tampil di layar kunci/notifikasi, dan tombol media (headset) berfungsi untuk play/pause/next/prev.
- **Volume tersimpan** — pilihan volume diingat lewat `localStorage`.
- **Link Spotify** — tombol "Buka di Spotify" muncul jika link diisi.
- **Judul tab dinamis** — berubah menjadi `Judul — Artis` sesuai lagu yang diputar.

### Panel Admin (`/admin`)

- Login Filament dengan warna tema **Amber**.
- CRUD **Musik** (tracks): judul, artis, headline, deskripsi, gambar slider, cover pemutar, file audio, link Spotify, lirik LRC, urutan, dan status tampil.
- **Upload file** ke disk `public` (gambar maks. 8 MB, audio maks. 50 MB).
- **Drag & drop urutan** lagu langsung dari tabel.
- **Toggle tampil/sembunyi** lagu tanpa membuka form.
- **Validasi format LRC** saat menyimpan.
- Pencarian berdasarkan judul/artis, hapus massal, dan indikator lagu yang punya lirik.
- File fisik gambar/audio otomatis dihapus saat track dihapus (kecuali masih dipakai track lain).

### Seeder Demo

`TrackSeeder` menyalin aset demo (gambar, audio, lirik) ke `storage/app/public/music/` dan membuat 5 track contoh: *Pipo Password*, *U & I*, *Melancholic*, *Kimino Shiranai Monogatari*, dan *Sakura Mitsutsuki*.

---

## Teknologi

| Komponen | Versi |
| --- | --- |
| PHP | ^8.3 |
| Laravel | ^13.17 |
| Filament | ^5.12 |
| Tailwind CSS | ^4.0 |
| Vite | ^8.0 |
| Database | MySQL / MariaDB / SQLite |
| Penyimpanan file | Disk `public` (`storage/app/public`) |

---

## Kebutuhan Sistem

- **PHP 8.3+** dengan ekstensi `fileinfo`, `pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath` (umumnya sudah aktif).
- **Composer 2**
- **Node.js 20+** dan **npm**
- **MySQL/MariaDB** atau **SQLite** (pilih salah satu)
- Ekstensi PHP `gd` atau `imagick` disarankan untuk pemrosesan gambar oleh Filament.

---

## Instalasi

```bash
# 1. Masuk ke folder proyek
cd MusicSlider

# 2. Install dependensi PHP
composer install

# 3. Siapkan environment
copy .env.example .env        # Windows
# cp .env.example .env        # macOS / Linux

# 4. Generate application key
php artisan key:generate
```

### 5. Konfigurasi database

**Opsi A — SQLite (paling cepat, default `.env.example`):**

```env
DB_CONNECTION=sqlite
```

Lalu buat file database:

```bash
# Windows (PowerShell)
New-Item -ItemType File -Force database/database.sqlite
# macOS / Linux
touch database/database.sqlite
```

**Opsi B — MySQL/MariaDB:**

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=music_slider
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `music_slider` terlebih dahulu (mis. lewat phpMyAdmin/Laragon/CLI).

### 6. Migrasi & data demo

```bash
php artisan migrate --seed
```

Ingin mulai bersih dan mengisi ulang data demo?

```bash
php artisan migrate:fresh --seed
```

> Seeder akan melewati lagu dengan pesan peringatan jika file asetnya tidak ditemukan. Aset demo berada di `database/seeders/assets/`.

### 7. Tautkan storage

```bash
php artisan storage:link
```

Wajib dijalankan agar gambar dan audio yang di-upload bisa diakses lewat `/storage/...`.

### 8. Build aset frontend

```bash
npm install
npm run build
```

> Halaman slider memakai aset statis di `public/music-slider/`, jadi tetap tampil tanpa build Vite. Build diperlukan untuk halaman bawaan Laravel dan aset Filament.

### 9. Buat akun admin

```bash
php artisan make:filament-user
```

Isi nama, email, dan password. Akun ini dipakai untuk login di `/admin`.

---

## Menjalankan Aplikasi

Cara termudah — satu perintah untuk server, queue, dan Vite:

```bash
composer dev
```

Atau jalankan terpisah:

```bash
php artisan serve      # http://localhost:8000
npm run dev            # opsional, untuk hot reload aset Vite
```

Buka:

- **Aplikasi:** <http://localhost:8000>
- **Panel admin:** <http://localhost:8000/admin>

---

## Mengelola Konten

1. Login ke `/admin`.
2. Buka menu **Musik** → **Buat**.
3. Isi data:

   | Field | Keterangan |
   | --- | --- |
   | Judul lagu | Wajib |
   | Artis | Wajib |
   | Judul kartu info | Nama karakter/judul yang tampil di atas deskripsi |
   | Link Spotify | Opsional, harus berupa URL valid |
   | Deskripsi | Opsional, tampil di panel info |
   | Gambar slider | Wajib, gambar utama di slider |
   | Cover pemutar | Opsional, fallback ke gambar slider |
   | File audio | Wajib, MP3/OGG/WAV/AAC/M4A, maks. 50 MB |
   | Lirik (LRC) | Opsional, tempel isi file `.lrc` |
   | Urutan | Angka kecil tampil lebih dulu |
   | Tampilkan di slider | Nonaktifkan untuk menyembunyikan tanpa menghapus |

4. Simpan. Lagu langsung muncul di halaman utama.
5. Di tabel Musik, seret baris untuk mengubah urutan atau klik toggle **Tampil** untuk menyembunyikan lagu.

---

## Format Lirik (LRC)

Tempel teks LRC dengan penanda waktu di awal baris:

```lrc
[00:00.00] Judul Lagu
[00:12.50] Baris lirik pertama
[00:18.20] Baris lirik kedua
[01:02.75] Baris lirik ketiga
```

Aturan yang didukung:

- Format waktu `[mm:ss]`, `[mm:ss.xx]`, atau `[mm:ss.xxx]`.
- Beberapa penanda waktu pada satu baris diperbolehkan (lirik berulang).
- Baris tanpa penanda waktu diabaikan.
- Lirik diurutkan otomatis berdasarkan waktu.
- Jika kosong, panel lirik menampilkan "Lirik belum tersedia."

---

## Kontrol Pemutar

| Aksi | Kontrol |
| --- | --- |
| Lagu sebelumnya / berikutnya | Tombol panah, `←` / `→` saat fokus di slider, swipe/drag, atau scroll horizontal trackpad |
| Pilih lagu tertentu | Klik slide, klik dot, atau `Home` / `End` |
| Play / pause | Tombol play, tombol media di headset, atau Media Session |
| Seek | Klik/geser progress bar, `←` / `→` saat fokus di progress bar (±5 detik), atau klik baris lirik |
| Volume | Klik/geser bar volume, atau `←` / `→` saat fokus di bar volume (±5%) |

---

## Struktur Proyek

```text
MusicSlider/
├── app/
│   ├── Filament/Resources/Tracks/
│   │   ├── TrackResource.php              # Resource admin "Musik"
│   │   ├── Pages/                         # List, Create, Edit
│   │   ├── Schemas/TrackForm.php          # Form + validasi LRC
│   │   └── Tables/TracksTable.php         # Tabel + reorder + toggle
│   ├── Http/Controllers/
│   │   ├── MusicSliderController.php      # Halaman utama
│   │   └── TrackAudioController.php       # Streaming audio (HTTP Range)
│   ├── Models/Track.php                   # Model + accessor URL + hapus file
│   └── Providers/Filament/AdminPanelProvider.php
├── database/
│   ├── migrations/                        # Tabel users, cache, jobs, tracks
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   ├── TrackSeeder.php                # Data & aset demo
│   │   ├── assets/                        # Gambar & audio demo
│   │   └── data/lrc/                      # File LRC demo
│   └── factories/
├── public/
│   ├── music-slider/
│   │   ├── slider.js                      # Logika slider, audio, LRC
│   │   ├── style.css                      # Tampilan halaman publik
│   │   └── fonts/                         # Font kustom
│   └── storage/                           # Symlink ke storage/app/public
├── resources/views/
│   └── music-slider.blade.php             # Markup halaman publik
├── routes/web.php
└── storage/app/public/music/
    ├── images/                            # Upload gambar & cover
    └── audio/                             # Upload audio
```

---

## Skema Data

Tabel `tracks`:

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `title` | string | Judul lagu |
| `artist` | string | Nama artis |
| `headline` | string | Judul kartu info / nama karakter |
| `description` | text, nullable | Deskripsi |
| `image_path` | string | Path gambar slider (disk `public`) |
| `cover_path` | string | Path cover pemutar |
| `audio_path` | string | Path file audio (disk `public`) |
| `spotify_url` | string, nullable | Link Spotify |
| `lrc` | longtext, nullable | Isi lirik format LRC |
| `sort_order` | unsigned int | Urutan tampil (default `0`) |
| `is_active` | boolean | Tampil di slider (default `true`) |
| `created_at`, `updated_at` | timestamp | Waktu dibuat/diubah |

Index: `(is_active, sort_order)` untuk query halaman utama.

---

## Rute

| Method | URI | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `music-slider` | Halaman utama slider & pemutar |
| GET | `/music/{track}/audio` | `track.audio` | Streaming audio dengan dukungan Range |
| GET | `/admin` | — | Panel admin Filament |
| GET | `/up` | — | Health check Laravel |

---

## Konfigurasi Penting

- **`APP_URL`** — sesuaikan dengan URL aplikasi (mis. `http://localhost:8000`). URL gambar memakai `asset()`, jadi mengikuti host request.
- **Disk `public`** — semua upload disimpan di `storage/app/public/music/`. Jangan lupa `php artisan storage:link`.
- **Batas upload** — form mengizinkan audio hingga 50 MB. Pastikan `php.ini` mendukung:
  ```ini
  upload_max_filesize = 64M
  post_max_size = 64M
  ```
- **Streaming audio** — audio selalu dilayani lewat route `track.audio` agar seek berfungsi. URL menyertakan `?v=<timestamp>` supaya browser memuat ulang saat file diganti.
- **Menghapus track** — file fisik ikut dihapus, tetapi file yang masih direferensikan track lain tetap dipertahankan.

---

## Testing & Format Kode

```bash
# Jalankan test
php artisan test

# Rapikan format kode (Laravel Pint)
vendor/bin/pint
```

Test bawaan memastikan halaman utama merespons `200`.

---

## Troubleshooting

**Gambar atau audio tidak muncul (404)**

```bash
php artisan storage:link
```

Pastikan juga file benar-benar ada di `storage/app/public/music/`.

**Tidak bisa login di `/admin`**

Belum ada akun admin. Jalankan:

```bash
php artisan make:filament-user
```

**Halaman kosong / "Belum ada musik"**

Tambahkan lagu lewat `/admin`, atau jalankan seeder:

```bash
php artisan db:seed --class=TrackSeeder
```

**Audio tidak bisa di-skip / progress bar tidak jalan**

Pastikan audio diakses lewat route `track.audio`, bukan URL statis langsung. Route ini menangani header `Range`.

**Error koneksi database**

Periksa `DB_*` di `.env`, pastikan database sudah dibuat, lalu:

```bash
php artisan config:clear
php artisan migrate
```

**Aset tampilan tidak berubah setelah edit**

```bash
php artisan optimize:clear
npm run build
```

---

## Lisensi & Kredit

Kode aplikasi dibangun di atas [Laravel](https://laravel.com) yang berlisensi MIT. Aset demo (gambar karakter, file audio, dan lirik) adalah milik pemiliknya masing-masing dan hanya disertakan sebagai contoh — ganti dengan konten yang Anda miliki haknya sebelum dipublikasikan.
