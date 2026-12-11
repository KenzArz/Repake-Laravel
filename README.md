# RePake

**Marketplace jual-beli barang bekas untuk mahasiswa Universitas Singaperbangsa Karawang (UNSIKA).**

[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Pest](https://img.shields.io/badge/Pest-5-0A0A0A)](https://pestphp.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](#lisensi)

RePake mempertemukan mahasiswa yang ingin menjual barang bekas dengan mahasiswa yang
membutuhkannya dalam satu ruang yang aman: identitas Google kampus, area COD di sekitar
kampus, chat langsung, tawar harga, riwayat transaksi, dan ulasan dua arah. Aplikasi web
dibangun dengan Laravel 13, Blade, Alpine.js, dan Tailwind CSS 4; REST API `/api/v1`
berbasis Sanctum disediakan untuk konsumen aplikasi Flutter.

| Lingkungan | URL |
|---|---|
| Produksi | <https://repake.dpdns.org> |
| Demo penilaian | <https://demo.repake.dpdns.org> |
| Repositori | <https://github.com/KenzArz/repake-laravel> |

> **Instance demo** memakai tiga persona juri dan data contoh yang bisa direset kapan saja.
> Lihat [Mode Demo Penilaian](#mode-demo-penilaian).

---

## Daftar Isi

1. [Tentang Proyek](#tentang-proyek)
2. [Fitur Utama](#fitur-utama)
3. [Teknologi](#teknologi)
4. [Alur Singkat](#alur-singkat)
5. [Kebutuhan Sistem](#kebutuhan-sistem)
6. [Instalasi](#instalasi)
7. [Konfigurasi `.env`](#konfigurasi-env)
8. [Setup Firebase](#setup-firebase)
9. [Data Awal & Seeder](#data-awal--seeder)
10. [Mode Demo Penilaian](#mode-demo-penilaian)
11. [Menjalankan Aplikasi](#menjalankan-aplikasi)
12. [Testing](#testing)
13. [REST API v1](#rest-api-v1)
14. [Struktur Proyek](#struktur-proyek)
15. [Deployment](#deployment)
16. [Troubleshooting](#troubleshooting)
17. [Kontribusi](#kontribusi)
18. [Lisensi](#lisensi)

---

## Tentang Proyek

Jual-beli barang bekas di lingkungan kampus biasanya berjalan di grup chat yang berantakan:
tidak ada katalog, tidak ada verifikasi identitas, tawar-menawar tercampur obrolan lain, dan
tidak ada riwayat transaksi. RePake merapikannya menjadi satu marketplace khusus UNSIKA.

**Masalah yang diselesaikan**

- Barang bekas tersebar di banyak grup chat dan cepat tenggelam.
- Penjual dan pembeli tidak punya identitas kampus yang terverifikasi.
- Kesepakatan harga dan titik COD tidak terdokumentasi.
- Tidak ada ulasan yang membantu pembeli berikutnya.

**Pendekatan RePake**

- **Identitas tunggal.** Login hanya lewat Google kampus (Firebase Authentication); server
  menolak email di luar `unsika.ac.id` beserta subdomainnya.
- **Satu alur transaksi.** Produk → chat → tawar → order COD → selesai → ulasan dua arah.
- **Lingkup kampus.** Titik COD berupa preset area di sekitar Karawang, ditambah deteksi
  lokasi browser untuk menampilkan produk terdekat.
- **Transparan.** Status order, status tawaran, dan riwayat transaksi tersimpan di database.
- **Dua konsumen.** Web untuk mahasiswa, dan API `/api/v1` untuk aplikasi Flutter.

**Batasan yang disengaja**

- Pembayaran dilakukan tunai saat COD; tidak ada payment gateway.
- Login password tidak tersedia untuk pengguna umum; akun admin tetap bisa dibuat lewat seeder.
- Realtime chat memakai polling, bukan WebSocket/SSE.

---

## Fitur Utama

| Area | Fitur | Status |
|---|---|---|
| Autentikasi | Login Google UNSIKA via Firebase, pembatasan domain email | Selesai |
| Autentikasi | Logout, sesi database, proteksi akun banned | Selesai |
| Beranda | Banner promo (carousel), kategori, produk terbaru, produk terdekat | Selesai |
| Katalog | Pencarian, saran pencarian, filter kategori/kondisi/harga/lokasi, pagination | Selesai |
| Produk | Detail produk, galeri gambar, info penjual, produk serupa, ulasan | Selesai |
| Produk | Jual produk (maks. 3 gambar, 5 MB/gambar), edit, hapus, tandai terjual | Selesai |
| Favorit | Simpan/hapus favorit, halaman daftar favorit | Selesai |
| Profil | Profil publik penjual, katalog penjual, ulasan penjual | Selesai |
| Profil | Edit nama/avatar (crop 1:1), ubah lokasi | Selesai |
| Chat | Percakapan per produk, polling pesan, kirim teks/gambar, hapus pesan, unread count | Selesai |
| Tawar | Ajukan, ubah, terima, tolak, batalkan tawaran | Selesai |
| Order | Order otomatis saat tawaran diterima, status COD, selesai/batal, tandai stok | Selesai |
| Ulasan | Ulasan dua arah per transaksi (pembeli ↔ penjual) | Selesai |
| Notifikasi | Notifikasi database untuk pesan, tawaran, dan keputusan tawaran | Selesai |
| Laporan | Laporan produk + unggah bukti (disk privat), moderasi admin | Selesai |
| Admin | Dashboard, CRUD kategori, CRUD banner + urutan, moderasi laporan | Selesai |
| Lokasi | Deteksi lokasi browser + preset area COD dengan cache | Selesai |
| API | REST API v1 dengan token Sanctum untuk aplikasi Flutter | Selesai |
| Demo | Mode persona juri (pembeli/penjual/admin) + reset data | Selesai |

---

## Teknologi

### Backend

| Komponen | Versi / Keterangan |
|---|---|
| PHP | 8.3+ |
| Laravel | 13.42 |
| Database | MySQL 8.0+ / MariaDB 10.6+ |
| Autentikasi API | Laravel Sanctum |
| Autentikasi web | Firebase Authentication (Google) + session Laravel |
| Queue / Cache / Session | Driver `database` |
| Testing | Pest 5 (PHPUnit 12 di bawahnya) |
| Formatter | Laravel Pint |

### Frontend

| Komponen | Versi / Keterangan |
|---|---|
| Template | Blade |
| Interaktivitas | Alpine.js 3 |
| Styling | Tailwind CSS 4 |
| Bundler | Vite 8 (butuh Node `^20.19` atau `>=22.12`) |
| Firebase SDK | Firebase JS 13 (dimuat dinamis saat login) |
| Font | Instrument Sans (Bunny Fonts) |

### Ekstensi PHP yang dibutuhkan

Wajib: `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`,
`pdo_mysql`, `fileinfo`, `curl`, `dom`, `xml`.

Opsional: `intl` (format tanggal/lokasi), `gd` (tidak wajib — konversi WebP dilakukan
di browser sebelum unggah).

---

## Alur Singkat

### Autentikasi

```text
Browser
  └─ Firebase Google Sign-In
       └─ ID token
            └─ POST /auth/firebase
                 └─ FirebaseTokenVerifier (verifikasi token + domain email)
                      ├─ web  → session Laravel (Auth::login)
                      └─ API  → token Sanctum (POST /api/v1/auth/firebase)
```

Email harus terverifikasi dan berada di domain yang diizinkan
(`FIREBASE_ALLOWED_DOMAINS`, default `unsika.ac.id`; subdomain ikut diterima).
Akun yang dibanned selalu ditolak.

### Transaksi

```text
Penjual pasang produk
  └─ Pembeli menemukan produk (katalog / beranda / pencarian)
       └─ Pembeli membuka chat
            └─ Pembeli mengajukan tawaran (offer)
                 ├─ ditolak / dibatalkan → chat tetap berjalan
                 └─ diterima
                      └─ Order dibuat otomatis (status: disepakati / menunggu COD)
                           ├─ COD selesai → status selesai
                           └─ batal → status batal (alasan bisa dicatat)
                                └─ Pembeli & penjual saling memberi ulasan
```

### Status order

| Status | Arti |
|---|---|
| `pending` | Order dibuat, belum disepakati |
| `disepakati` | Menunggu COD |
| `selesai` | Transaksi selesai |
| `batal` | Dibatalkan |

### Status tawaran

| Status | Arti |
|---|---|
| `pending` | Menunggu keputusan penjual |
| `accepted` | Diterima, order dibuat |
| `rejected` | Ditolak |
| `cancelled` | Dibatalkan pembeli |

---

## Kebutuhan Sistem

### Minimum

- PHP 8.3 dengan ekstensi wajib di atas
- Composer 2
- Node.js `^20.19` atau `>=22.12` dan npm
- MySQL 8.0+ atau MariaDB 10.6+
- Git

### Disarankan

- 2 vCPU, 2 GB RAM untuk pengembangan
- 2 vCPU, 4 GB RAM untuk produksi kecil
- HTTPS di produksi (wajib untuk cookie `Secure` dan Firebase)

### Cek cepat

```bash
php -v
composer -V
node -v
npm -v
mysql --version
```

---

## Instalasi

### 1. Clone repositori

```bash
git clone https://github.com/KenzArz/repake-laravel.git
cd repake-laravel
```

### 2. Pasang dependensi

```bash
composer install
npm ci
```

Gunakan `npm ci` agar versi paket sesuai `package-lock.json`. Jika lockfile berubah,
pakai `npm install`.

### 3. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
```

Buka `.env`, lalu isi minimal:

```env
APP_URL=http://localhost:8000

DB_DATABASE=repake_db
DB_USERNAME=root
DB_PASSWORD=

FIREBASE_API_KEY=...
FIREBASE_AUTH_DOMAIN=...
FIREBASE_PROJECT_ID=...
FIREBASE_APP_ID=...
FIREBASE_ALLOWED_DOMAINS=unsika.ac.id

ADMIN_EMAIL=email-google-kamu@unsika.ac.id
```

Detail setiap variabel ada di [Konfigurasi `.env`](#konfigurasi-env).

### 4. Buat database

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS repake_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` bila tidak memakai `root`.

### 5. Migrasi dan seed

```bash
php artisan migrate
php artisan db:seed
```

`db:seed` menjalankan `DatabaseSeeder`: kategori, area COD, admin, dan banner.
Jika `ADMIN_EMAIL` kosong, `AdminSeeder` dilewati dengan peringatan.

### 6. Tautkan storage

```bash
php artisan storage:link
```

Wajib agar gambar hasil unggah (produk, banner, avatar) bisa diakses browser.

### 7. Build aset frontend

```bash
npm run build
```

Untuk pengembangan dengan hot-reload, lewati langkah ini dan jalankan `composer dev`
(lihat [Menjalankan Aplikasi](#menjalankan-aplikasi)).

### 8. Jalankan

```bash
composer dev
```

Buka <http://localhost:8000>.

### Ringkasan perintah Composer

| Perintah | Isi |
|---|---|
| `composer setup` | `composer install` + salin `.env` + `key:generate` + `migrate --force` + `npm install` + `npm run build` |
| `composer dev` | Menjalankan server, queue listener, log (`pail`), dan Vite sekaligus |
| `composer dev-lan` | Sama seperti `dev`, tetapi server dan Vite bind ke `0.0.0.0` |
| `composer test` | `config:clear` lalu `php artisan test` |
| `composer lint` | `pint --test` |

> **Penting:** `composer setup` **tidak** menjalankan `db:seed` dan **tidak** membuat
> `storage:link`. Setelah `composer setup`, tetap jalankan:
>
> ```bash
> php artisan db:seed
> php artisan storage:link
> ```

### Mengimpor dump database (opsional)

Repositori menyertakan `repake_db.sql` berisi skema + data contoh siap pakai
(8 produk, 3 banner, 8 kategori, 7 area COD). Berguna untuk demo cepat tanpa seed manual.

```bash
mysql -u root repake_db < repake_db.sql
php artisan optimize:clear
```

Dump memakai `DROP TABLE IF EXISTS`, jadi **menimpa** tabel yang namanya sama.
Jangan impor ke database yang datanya ingin dipertahankan.

---

## Konfigurasi `.env`

Semua nilai di bawah adalah contoh. Jangan pernah meng-commit `.env` asli.

### Aplikasi

| Variabel | Contoh | Keterangan |
|---|---|---|
| `APP_NAME` | `RePake` | Nama aplikasi |
| `APP_ENV` | `local` | `local` untuk pengembangan, `production` untuk server |
| `APP_KEY` | `base64:...` | Hasil `php artisan key:generate` |
| `APP_DEBUG` | `false` | **Wajib `false` di produksi** |
| `APP_URL` | `https://repake.example.com` | URL publik, dipakai untuk tautan dan aset |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu |
| `APP_LOCALE` | `id` | Bahasa aplikasi |
| `TRUSTED_PROXIES` | kosong / `*` | Isi bila di belakang reverse proxy |

### Database

| Variabel | Contoh |
|---|---|
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `repake_db` |
| `DB_USERNAME` | `repake` |
| `DB_PASSWORD` | `rahasia` |

### Session, cache, queue, storage

| Variabel | Default | Keterangan |
|---|---|---|
| `SESSION_DRIVER` | `database` | Sesi disimpan di tabel `sessions` |
| `SESSION_ENCRYPT` | `true` | Isi sesi dienkripsi |
| `SESSION_SECURE_COOKIE` | otomatis | `true` saat `APP_ENV=production`; isi manual bila perlu |
| `CACHE_STORE` | `database` | Cache di tabel `cache` |
| `QUEUE_CONNECTION` | `database` | Queue di tabel `jobs` |
| `FILESYSTEM_DISK` | `local` | Disk default; gambar memakai disk `public` secara eksplisit |

### Mail

| Variabel | Default | Keterangan |
|---|---|---|
| `MAIL_MAILER` | `log` | Email ditulis ke log, tidak dikirim |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Ganti dengan alamat resmi |

### Firebase

| Variabel | Keterangan |
|---|---|
| `FIREBASE_API_KEY` | Web API key dari Firebase Console |
| `FIREBASE_AUTH_DOMAIN` | `<project>.firebaseapp.com` |
| `FIREBASE_PROJECT_ID` | ID project Firebase |
| `FIREBASE_APP_ID` | App ID web |
| `FIREBASE_ALLOWED_DOMAINS` | Daftar domain email yang boleh login, pisahkan koma |

### Admin

| Variabel | Keterangan |
|---|---|
| `ADMIN_EMAIL` | Email Google yang dijadikan admin oleh `AdminSeeder` |
| `ADMIN_PASSWORD` | Opsional; hanya dipakai saat akun admin pertama kali dibuat |

### Mode demo

| Variabel | Default | Keterangan |
|---|---|---|
| `DEMO_MODE` | `false` | `true` hanya di instance demo |
| `DEMO_BUYER_EMAIL` | `juri.pembeli@demo.local` | Persona pembeli |
| `DEMO_SELLER_EMAIL` | `juri.penjual@demo.local` | Persona penjual |
| `DEMO_ADMIN_EMAIL` | `juri.admin@demo.local` | Persona admin |
| `DEMO_URL` | `https://demo.repake.dpdns.org` | Tautan demo di modal login produksi |
| `DEMO_PRODUCTION_URL` | `https://repake.dpdns.org` | Tautan produksi di modal login demo |

Setelah mengubah `.env`:

```bash
php artisan optimize:clear
```

---

## Setup Firebase

Login web dan API memakai **Firebase Authentication dengan provider Google**.

### Langkah di Firebase Console

1. **Build → Authentication → Sign-in method → Google → Enable.**
2. **Authentication → Settings → Authorized domains**, pastikan berisi:
   - `localhost`
   - domain produksi (mis. `repake.dpdns.org`)
   - domain demo (mis. `demo.repake.dpdns.org`)
3. **Project settings → General → Your apps → Web app**, salin `apiKey`, `authDomain`,
   `projectId`, dan `appId` ke `.env`.
4. Isi `FIREBASE_ALLOWED_DOMAINS` dengan domain email kampus, mis. `unsika.ac.id`.
   Subdomain otomatis ikut diterima.

### Catatan keamanan

- `FIREBASE_API_KEY` **bukan rahasia**; nilainya memang terlihat di browser.
- Jangan membatasi API key dengan *HTTP referrer* jika key yang sama dipakai server untuk
  `accounts:lookup`, karena request server tidak mengirim referrer dan verifikasi login
  akan gagal.
- Domain email tetap diverifikasi ulang di server. Membatasi domain di Firebase Console
  saja tidak cukup.
- Login Google memerlukan HTTPS di produksi. Di HTTP biasa, cookie `Secure` tidak terkirim.

---

## Data Awal & Seeder

| Seeder | Isi | Aman diulang? |
|---|---|---|
| `DatabaseSeeder` | Memanggil `CategorySeeder`, `CodAreaSeeder`, `AdminSeeder`, `BannerSeeder` | Ya |
| `CategorySeeder` | 8 kategori: Elektronik, Pakaian, Perabot, Olahraga, Buku, Hobi, Otomotif, Lainnya | Ya (`updateOrCreate`) |
| `CodAreaSeeder` | 7 preset area COD di Karawang/Bekasi | Ya (`updateOrCreate`) |
| `AdminSeeder` | Akun admin dari `ADMIN_EMAIL` | Ya (tidak menimpa password) |
| `BannerSeeder` | 3 banner promo beranda | Ya (`updateOrCreate` by `sort_order`) |
| `ProductionSampleSeeder` | 8 produk + 10 gambar produksi | **Tidak** — memakai `forceCreate` |
| `DemoSeeder` | 3 persona, 14 produk, 3 percakapan, 2 order, ulasan | Hanya lewat `demo:reset` |

### Perintah seed

```bash
# Data inti (kategori, area COD, admin, banner)
php artisan db:seed

# Data contoh produksi — jalankan SEKALI saja
php artisan db:seed --class=ProductionSampleSeeder --force

# Data demo penilaian (menghapus lalu mengisi ulang)
php artisan demo:reset --force

# Bangun ulang skema dari nol (HANYA di lokal/demo)
php artisan demo:reset --force --fresh
```

> **Peringatan:** `demo:reset` mengosongkan tabel pengguna, produk, order, chat, dan
> turunannya, lalu mengisi ulang. Perintah ini menolak berjalan saat `APP_ENV=production`.

### Kredensial demo

Persona demo memakai email domain `demo.local` dan **tidak** memakai password — login
dilakukan lewat tombol persona.

| Persona | Nama tampilan | Email |
|---|---|---|
| Pembeli | Alya Ramadhani | `juri.pembeli@demo.local` |
| Penjual | Rizky Pratama | `juri.penjual@demo.local` |
| Admin | Admin Repake Demo | `juri.admin@demo.local` |

---

## Mode Demo Penilaian

Mode demo membuat instance bisa dipakai juri/dosen tanpa akun kampus. Panel
**Ganti Akun Persona** muncul otomatis di halaman.

### Syarat aktif

```env
APP_ENV=local          # atau staging — BUKAN production
DEMO_MODE=true
DEMO_URL=https://demo.repake.dpdns.org
SESSION_SECURE_COOKIE=true   # bila diakses lewat HTTPS
```

`DemoLoginController` dan `DemoResetController` sengaja menolak berjalan saat
`app()->isProduction()`, meskipun `DEMO_MODE=true` terbawa ke server.

### Reset data demo

```bash
php artisan demo:reset --force
```

Perintah ini menghapus data demo lalu mengisi ulang dalam satu transaksi, tanpa DDL.
Gunakan `--fresh` hanya saat ada migrasi baru yang mengubah skema.

Panel juga menyediakan tombol reset untuk persona admin
(`POST /demo/reset`, dibatasi throttle `demo-reset`).

### Alamat lama

| Rute | Fungsi |
|---|---|
| `POST /demo/masuk/{persona}` | Login sebagai `pembeli`, `penjual`, atau `admin` |
| `POST /demo/reset` | Reset data demo (khusus persona admin) |

---

## Menjalankan Aplikasi

### Cara utama

```bash
composer dev
```

Perintah ini menjalankan empat proses:

| Proses | Perintah |
|---|---|
| Server | `php artisan serve` |
| Queue | `php artisan queue:listen --tries=1` |
| Log | `php artisan pail` |
| Vite | `npm run dev` |

### Manual

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev

# Terminal 3 (opsional)
php artisan queue:listen --tries=1
```

### Akses dari perangkat lain (LAN)

```bash
composer dev-lan
```

Atau set di `.env`:

```env
VITE_DEV_HOST=0.0.0.0
VITE_HMR_HOST=192.168.1.10
```

Kedua nilai harus diisi bersamaan. Tanpa `VITE_HMR_HOST`, browser (terutama Chrome di
Windows) gagal memuat aset dari `0.0.0.0`.

### Catatan produksi

- Hapus `public/hot` jika tertinggal dari sesi `npm run dev`; jika tidak, Laravel akan
  merujuk ke server Vite yang tidak ada.
- Jalankan `npm run build` setiap kali aset berubah.
- Jangan pernah menjalankan `composer` dengan `sudo`.

---

## Testing

Proyek memakai **Pest 5**. Semua test berada di `tests/Feature` dan `tests/Unit`.

```bash
# Seluruh suite
php artisan test

# Ringkas
php artisan test --compact

# Satu file
php artisan test tests/Feature/ChatOfferTest.php

# Filter nama test
php artisan test --filter=offer
```

### Database test

`phpunit.xml` secara default memakai MySQL dengan database `repake_testing`:

```env
DB_CONNECTION=mysql
DB_DATABASE=repake_testing
DB_USERNAME=root
DB_PASSWORD=
```

Siapkan sekali:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS repake_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Atau jalankan tanpa MySQL memakai SQLite in-memory:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
```

### Formatter

```bash
./vendor/bin/pint          # perbaiki
./vendor/bin/pint --test   # cek saja
```

---

## REST API v1

API ditujukan untuk aplikasi Flutter. Basis URL: `/api/v1`.

### Autentikasi

1. Aplikasi Flutter mendapatkan Firebase ID token dari Google Sign-In.
2. Kirim ke `POST /api/v1/auth/firebase` dengan body `{ "id_token": "..." }`.
3. Respons berisi token Sanctum. Sertakan pada request berikutnya:

```http
Authorization: Bearer <token>
Accept: application/json
```

### Format respons

```json
{
  "data": {},
  "message": "",
  "meta": {}
}
```

Error memakai `{ "message": "...", "errors": {} }`.

### Grup endpoint

| Grup | Endpoint utama |
|---|---|
| Auth | `POST /auth/firebase`, `POST /auth/logout` |
| Beranda | `GET /home`, `GET /categories` |
| Lokasi COD | `GET /cod-areas` (opsional `?city=Karawang`) |
| Produk | `GET /products`, `GET /products/suggestions`, `GET /products/{id}`, `GET /products/{id}/reviews` |
| Produk (tulis) | `POST /products`, `PUT /products/{id}`, `DELETE /products/{id}`, `POST /products/{id}/report` |
| Profil | `GET /me`, `PATCH /me`, `PUT /me/location`, `GET /me/products`, `GET /me/reviews` |
| Penjual publik | `GET /sellers/{seller}` |
| Favorit | `GET /favorites`, `POST /favorites/{id}/toggle` |
| Order | `GET /orders`, `PATCH /orders/{order}/status` |
| Ulasan | `POST /orders/{order}/reviews`, `PATCH /reviews/{review}`, `DELETE /reviews/{review}` |
| Chat | `GET /chats`, `POST /chats`, `GET /chats/unread-count`, `GET /chats/{conversation}`, `GET /chats/{conversation}/messages`, `POST /chats/{conversation}/messages` |
| Offer | `PUT /chats/{conversation}/messages/{message}/offer`, `POST .../accept`, `POST .../reject`, `POST .../cancel`, `POST /chats/{conversation}/sold` |
| Notifikasi | `GET /notifications`, `GET /notifications/unread-count`, `POST /notifications/read-all` |

Produk dan penjual memakai UUID sebagai identitas pada API.

### Rate limit

| Limiter | Batas |
|---|---|
| `auth` | 10 / menit / IP |
| `demo-login` | 30 / menit / IP |
| `demo-reset` | 6 / menit / user atau IP |
| `public-browse` | 60 / menit / IP |
| `search` | 60 / menit / IP |
| `api` | 120 / menit / user login, 60 / menit / tamu per IP |
| `chat` | 120 / menit / user atau IP |
| `location` | 30 / menit / user atau IP |

Limiter `api` terpasang pada endpoint publik maupun terautentikasi. Endpoint publik tetap menerima header `Authorization` (opsional): token valid mengisi `is_favorite` dan `viewer` tanpa memaksa login, sedangkan tamu tetap mendapat `60` request/menit per IP. Endpoint chat memakai `throttle:chat` dan `PUT /me/location` memakai `throttle:location`.

---

## Struktur Proyek

```text
app/
├── Console/Commands/          # demo:reset, reports:migrate-evidence
├── Http/
│   ├── Controllers/
│   │   ├── Admin/             # dashboard, kategori, banner, laporan
│   │   ├── Api/V1/            # REST API untuk Flutter
│   │   ├── Auth/              # Firebase login/logout
│   │   ├── Demo/              # login persona & reset demo
│   │   └── ...                # home, produk, chat, order, profil, dll.
│   ├── Middleware/            # banned, admin, security headers, last seen
│   └── Requests/              # validasi form
├── Models/                    # User, Product, Order, Conversation, ...
├── Notifications/             # NewMessage, OfferDecided
├── Services/                  # Firebase verifier, image storage, location
└── Support/                   # ApiResponse, MediaUrl

database/
├── migrations/                # 34 migrasi
├── seeders/                   # 7 seeder
└── factories/

resources/
├── css/                       # Tailwind + token tema
├── js/                        # Alpine, chat, upload, lokasi, Firebase
└── views/                     # Blade (home, products, chat, admin, ...)

routes/
├── web.php                    # rute web
└── api.php                    # /api/v1

public/
├── images/banners/            # banner promo
├── images/categories/         # ikon kategori
├── images/production/         # aset contoh produksi
└── build/                     # hasil Vite (gitignored)

tests/
├── Feature/                   # 42 file
└── Unit/                      # 2 file
```

---

## Deployment

Panduan langkah demi langkah untuk VPS Azure/Ubuntu ada di
[`PANDUAN-INSTALASI.md`](PANDUAN-INSTALASI.md). Ringkasannya:

### 1. Prasyarat server

```bash
sudo apt update
sudo apt install -y nginx mysql-server php8.3-fpm php8.3-cli php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-mysql php8.3-zip unzip git
```

Pasang Composer 2 dan Node.js 20/22 sesuai dokumentasi resmi masing-masing.

### 2. Ambil kode dan dependensi

```bash
sudo mkdir -p /var/www/repake
sudo chown -R "$USER":www-data /var/www/repake
git clone https://github.com/KenzArz/repake-laravel.git /var/www/repake
cd /var/www/repake

composer install --no-dev --optimize-autoloader
```

Jangan pernah menjalankan Composer dengan `sudo`.

### 3. Environment produksi

```bash
cp .env.example .env
php artisan key:generate
```

Wajib di `.env` produksi:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-kamu

DB_DATABASE=repake_db
DB_USERNAME=repake
DB_PASSWORD=...

SESSION_SECURE_COOKIE=true
```

### 4. Database

```bash
mysql -u root -p -e "CREATE DATABASE repake_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'repake'@'localhost' IDENTIFIED BY 'password-kuat';"
mysql -u root -p -e "GRANT ALL PRIVILEGES ON repake_db.* TO 'repake'@'localhost'; FLUSH PRIVILEGES;"

php artisan migrate --force
php artisan db:seed --force
```

Atau impor data siap pakai:

```bash
mysql -u repake -p repake_db < repake_db.sql
```

### 5. Storage dan aset

```bash
php artisan storage:link
npm ci && npm run build
rm -f public/hot
```

### 6. Permission

```bash
sudo chown -R "$USER":www-data /var/www/repake
sudo find /var/www/repake -type d -exec chmod 2775 {} \;
sudo find /var/www/repake -type f -exec chmod 664 {} \;
sudo chmod -R 775 /var/www/repake/storage /var/www/repake/bootstrap/cache
```

### 7. Nginx

```nginx
server {
    listen 80;
    server_name repake.example.com;
    root /var/www/repake/public;
    index index.php;

    client_max_body_size 20M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param HTTPS $https if_not_empty;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/repake /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

`client_max_body_size 20M` harus sejalan dengan `public/.user.ini`
(`post_max_size=20M`, `upload_max_filesize=6M`).

### 8. HTTPS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d repake.example.com
```

Setelah HTTPS aktif, pastikan `APP_URL` memakai `https://` dan
`SESSION_SECURE_COOKIE=true`.

### 9. Optimasi

```bash
php artisan optimize:clear
php artisan optimize
```

### 10. Alur update

```bash
cd /var/www/repake
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize:clear
php artisan optimize
```

> **Jangan** menjalankan `php artisan migrate:fresh` atau `migrate:refresh` di server
> berisi data nyata.

### Checklist produksi

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` terisi
- [ ] `APP_URL` memakai HTTPS
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `DEMO_MODE=false`
- [ ] Database dan user MySQL khusus aplikasi
- [ ] `php artisan storage:link` sudah dijalankan
- [ ] `public/hot` tidak ada
- [ ] `npm run build` sudah dijalankan
- [ ] Permission `storage/` dan `bootstrap/cache/` benar
- [ ] Domain produksi terdaftar di Firebase Authorized domains
- [ ] `client_max_body_size 20M` di Nginx
- [ ] Backup database terjadwal

---

## Troubleshooting

### 1. Gambar produk/banner tidak tampil

```bash
php artisan storage:link
php artisan optimize:clear
curl -I https://domain-kamu/storage/produk/contoh.webp
```

Penyebab umum:

- `storage:link` belum dijalankan.
- `APP_URL` salah sehingga URL aset menunjuk domain lain.
- Folder `public/images/production/` belum ada karena kode di server masih versi lama.
- `public/hot` tertinggal sehingga aset menunjuk ke server Vite.

### 2. Tombol persona demo menghasilkan 404

Pesan toast "Halaman atau data yang Anda cari tidak ditemukan" berarti
`POST /demo/masuk/{persona}` dibalas 404.

```bash
php artisan about | grep -i environment
php artisan tinker --execute="echo app()->environment().' | '.var_export(config('demo.enabled'), true);"
grep -nE '^(APP_ENV|DEMO_MODE)=' .env
```

Perbaikan:

```env
APP_ENV=local
DEMO_MODE=true
```

```bash
php artisan optimize:clear
php artisan demo:reset --force
```

Penyebab lain: user persona belum ada di database. `demo:reset` membuatnya.

### 3. `Class "Laravel\Boost\BoostServiceProvider" not found`

Terjadi saat `composer install --no-dev` karena `laravel/boost` hanya ada di
`require-dev`, tetapi `bootstrap/cache/packages.php` lama masih merujuknya.

```bash
cd /var/www/repake
sudo rm -f bootstrap/cache/*.php
rm -rf vendor
composer install --no-dev --optimize-autoloader
```

Jalankan Composer sebagai user pemilik proyek, bukan root.

### 4. `419 Page Expired`

- Pastikan `APP_KEY` terisi.
- Di HTTPS, set `SESSION_SECURE_COOKIE=true`.
- Set `APP_URL` sesuai domain yang dibuka.
- Bersihkan cache: `php artisan optimize:clear`.
- Pastikan `SESSION_DOMAIN=null` kecuali memakai subdomain.

### 5. Upload gambar gagal (413 / validation)

- Nginx: `client_max_body_size 20M;`
- PHP-FPM membaca `public/.user.ini`; restart PHP-FPM setelah mengubahnya:

```bash
sudo systemctl restart php8.3-fpm
```

- Batas aplikasi: maksimal 3 gambar, 5 MB per gambar, format JPG/PNG/WebP.

### 6. Login Google gagal

- Domain harus terdaftar di Firebase **Authorized domains**.
- Aplikasi harus diakses lewat HTTPS (kecuali `localhost`).
- Jangan membatasi API key dengan HTTP referrer bila server memakai key yang sama.
- Pastikan `FIREBASE_ALLOWED_DOMAINS` mencakup domain email pengguna.
- Cek `storage/logs/laravel.log` untuk pesan verifikasi token.

### 7. Data demo kembali kosong setelah restart

Instance produksi memakai `DEMO_MODE=false`, sehingga tidak ada persona. Untuk demo:

```bash
php artisan demo:reset --force
```

Pastikan tidak ada proses lain yang menjalankan `migrate:fresh` atau mengosongkan tabel.

### 8. Aset lama masih muncul setelah `npm run build`

- Hapus `public/hot`.
- Jalankan `php artisan optimize:clear`.
- Hard refresh browser (`Ctrl+Shift+R`).
- Pastikan `public/build/manifest.json` diperbarui.

### 9. `LazyLoadingViolationException` di non-produksi

`AppServiceProvider` mengaktifkan `Model::preventLazyLoading()` saat bukan produksi.
Ubah query menjadi eager loading (`with(...)`) atau jalankan dengan `APP_ENV=production`
untuk melihat perilaku produksi.

---

## Kontribusi

### Alur branch

```text
main ← feature/nama-fitur
     ← fix/nama-bug
     ← refactor/nama-modul
     ← docs/nama-dokumen
```

### Commit

Gunakan Conventional Commits:

```text
feat(products): tambah filter kondisi
fix(chat): perbaiki unread count
refactor(seed): samakan preset area COD
docs(readme): tulis ulang panduan instalasi
test(order): tambah kasus pembatalan
```

### Sebelum push

```bash
./vendor/bin/pint --test
php artisan test
npm run build
```

### Pull request

1. Branch dari `main`.
2. Sertakan test untuk perubahan perilaku.
3. Pastikan `pint` dan seluruh test lulus.
4. Jelaskan perubahan dan cara mengujinya.

---

## Lisensi

Dirilis di bawah [MIT License](https://opensource.org/licenses/MIT).

---

## Kredit

Dibangun untuk kebutuhan pembelajaran dan penilaian mata kuliah Framework Web
Program Studi Informatika, Universitas Singaperbangsa Karawang.

- Laravel — <https://laravel.com/docs>
- Pest — <https://pestphp.com/docs>
- Tailwind CSS — <https://tailwindcss.com/docs>
- Alpine.js — <https://alpinejs.dev>
- Firebase — <https://firebase.google.com/docs>

---

**Versi:** 2.0.0 · **Terakhir diperbarui:** Desember 2026
