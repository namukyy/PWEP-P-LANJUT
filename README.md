# 🏡 Kosdedor - Sistem Informasi Pencarian Kost RT 07 Trini (Laravel & Bootstrap)

> **Proyek Pemrograman Web Lanjut (Kelompok 5)**  
> Implementasi Desain UI/UX Figma: [KEL-5 / Kosdedor](https://www.figma.com/design/L3YmCBTSyTbDaOAVliLUUx/KEL-5)

Platform pencarian dan manajemen kost berbasis **Laravel 13** dan **Bootstrap 5.3** yang berfokus pada kawasan **RT 07 Trini, Sinduadi, Mlati, Kabupaten Sleman, D.I. Yogyakarta** (dekat kampus UTY).

---

## 🎨 Fitur Utama (Mengikuti Desain UI/UX Figma KEL-5)

1. **Role Switcher Simulator Bar (`div.demo`)**:
   - Di bagian paling atas web terdapat bar simulasi peran: **[Tamu]**, **[Pengguna]**, **[Pemilik kost]**, dan **[Admin]**.
   - Dosen atau pengguna dapat dengan mudah beralih perspektif peran dalam 1 klik.
   - Untuk **[Pemilik kost]** dan **[Admin]**, tamu diarahkan ke halaman masuk; dashboard `/pemilik` dan `/admin` hanya dapat dibuka setelah login dengan akun berperan sesuai (data pelanggan/pengajuan tidak ditampilkan ke tamu).

2. **Beranda / Halaman Tamu (`/`)**:
   - **Hero Section**:
     - Judul: *"Kost di RT 07 Trini, sudah dicek pengurus warga."*
     - Subjudul: *"Semua kost di Kosdedor terdaftar lewat admin dan memenuhi SOP lingkungan. Cari, bandingkan, lalu nego langsung dengan pemiliknya."*
     - Search bar terintegrasi: Filter Tipe Kost (*Semua tipe, Putra, Putri, Campur*), Input Harga Maksimal (Rp), dan Tombol Cari.
   - **Board 3 Keunggulan Warga**:
     - `✔` **Terverifikasi RT 07** *(Pemilik mendaftar lewat admin)*
     - `💬` **Nego Langsung** *(Pesan otomatis sudah terisi)*
     - `📍` **Hanya area Trini, Sleman** *(Dekat, tetangga, mudah dicek)*
   - **Section Kost yang Masih Kosong**:
     - Kartu kamar kost (*Kos Melati, Kos Anggrek, Kos Dahlia*) lengkap dengan badge status "Tersedia", tombol favorit `♡`, emoji ikon unik, dan badge "Terverifikasi RT 07".
   - **Section Kenapa Kosdedor**:
     - 4 pilar fitur: *Pemilik terverifikasi*, *Status kamar terbaru*, *Aturan kost jelas*, dan *Ada admin saat butuh*.
   - **Section CTA Mitra**:
     - *"Punya kost di RT 07? Ajukan diri ke admin. Setelah lolos SOP, akun pemilik Anda aktif."* &rarr; Tombol *"Ajukan Jadi Mitra"*.
   - **Floating Action Button**: *"💬 Butuh bantuan?"*

3. **Cari Kost & Detail Nego (`/kost`, `/kost/{id}`)**:
   - Pencarian real-time berdasarkan kata kunci nama/jalan, tipe kost, dan rentang budget.
   - Halaman detail kamar lengkap dengan spesifikasi, fasilitas, daftar kamar, dan form **Nego Langsung** yang otomatis mengirim penawaran ke pemilik kost.
   - Tombol langsung terhubung ke WhatsApp pemilik kost.

4. **Form Ajukan Jadi Mitra (`/jadi-mitra`)**:
   - Formulir pendaftaran pemilik kost baru: Nama Pemilik, Nama Kost, Alamat RT 07 Trini, Nomor WhatsApp, dan Jumlah Kamar.
   - Data otomatis masuk ke dashboard Admin untuk diverifikasi.

5. **Dashboard Pemilik Kost (`/pemilik`, wajib login sebagai pemilik)**:
   - Sapaan pemilik (*"Halo, Bu Sri. Kelola kamar Kos Melati di sini."*).
   - 4 Kartu Statistik: **Total kamar (12)**, **Kamar kosong (3)**, **Pesan nego baru (2)**, dan **Rating (4,6)**.
   - Tabel **Kamar Saya** (*A1, A2, B1*) dengan aksi 1-klik untuk toggle status (*Tandai penuh / Tandai tersedia*) dan modal tambah kamar baru.
   - Kotak **Pesan Masuk**: Membaca penawaran nego dari calon penghuni (*contoh: Rizky*) beserta tombol balas langsung ke WhatsApp.

6. **Dashboard Admin RT 07 (`/admin`, wajib login sebagai admin)**:
   - 4 Kartu Statistik: **Kost terdaftar (6)**, **Menunggu verifikasi (2)**, **Pengguna (48)**, dan **Kendala masuk (1)**.
   - Tabel **Pengajuan Pemilik Kost**: Verifikasi calon mitra baru (*Pak Hadi - Kos Sakura, Bu Lestari - Kos Teratai*) dengan tombol **Setujui** atau **Tolak**.
   - Kotak **Kendala dari Pengguna**: Memantau laporan kendala (*contoh: Dina melaporkan harga berbeda*).

7. **Halaman Autentikasi (`/masuk`)**:
   - Tab *Masuk* dan *Daftar*.
   - Pilihan peran: *Pengguna*, *Pemilik kost*, dan *Admin*.

8. **Booking Kamar & Pembayaran DP via Midtrans Sandbox**:
   - Pengguna memilih kamar berstatus `Tersedia` di halaman detail kost, lalu mengisi form booking (nama penyewa, WhatsApp, email, tanggal masuk, durasi, catatan).
   - Total sewa (`harga kamar × durasi`) dan DP (`20%` dari total sewa) dihitung **di server**; input nominal dari klien diabaikan.
   - Saat booking dibuat, kamar dikunci dengan `lockForUpdate` dan berubah menjadi `Dipesan`. Sistem membuat `booking` berstatus `pending_payment` beserta `payment` berstatus `pending` dengan `order_id` unik (contoh `KD-20261217-0001-1`), lalu meminta token Snap ke Midtrans.
   - Halaman `/booking/{id}` menampilkan rincian biaya, sisa yang dibayar langsung ke pemilik, hitung mundur batas bayar **30 menit**, dan tombol Snap (`snap.pay`). Callback browser (sukses/pending/error) hanya memuat ulang halaman; status resmi hanya berasal dari webhook.
   - Endpoint webhook `POST /midtrans/webhook` memverifikasi signature `SHA512(order_id + status_code + gross_amount + Signature Secret Key)`, `order_id`, dan nominal. Notifikasi valid dicatat di `payment_log`, diproses idempotent di dalam transaksi database, dan transisi statusnya:
     - `settlement` / `capture` + fraud `accept` → payment `paid`, booking `menunggu_konfirmasi`, kamar tetap `Dipesan`.
     - `expire` → payment `expired`, booking `expired`, kamar `Tersedia`.
     - `cancel`/`deny`/`failure` → payment `failed`, booking `cancelled`, kamar `Tersedia`.
     - `refund` → payment & booking `refunded`, kamar `Tersedia`.
     - Signature salah, order tidak dikenal, atau nominal tidak cocok → HTTP 400 dan tetap dicatat di `payment_log`.
     - Notifikasi uji dari tombol **Test notification URL** dashboard Midtrans (`order_id` berawalan `payment_notif_test_` dengan signature valid) dicatat sebagai `midtrans.test_notification` dan dibalas HTTP 200 tanpa menyentuh booking/payment, sehingga tombol uji dashboard menampilkan sukses.
   - Dashboard pemilik menampilkan section **Pesanan masuk**. Pemilik dapat **Konfirmasi** (booking `confirmed`, kamar `Penuh`), **Tolak** (booking `rejected`, kamar `Tersedia`, payment tetap `paid` menunggu refund admin), atau **Selesaikan sewa** pada booking `confirmed` (booking `completed`, kamar kembali `Tersedia`). Kamar `Dipesan` tidak dapat di-toggle manual.
   - Dashboard admin menampilkan **Transaksi & refund** dengan tombol **Proses Refund** yang memanggil Midtrans `POST /v2/{order_id}/refund` untuk booking `rejected` atau pembayaran yang telat masuk setelah booking `expired`/`cancelled`.
   - Scheduler `bookings:expire` berjalan tiap menit untuk menandai booking `pending_payment` yang melewati `expires_at` menjadi `expired`, payment `pending` menjadi `expired`, dan melepas kamar `Dipesan` kembali `Tersedia`.

---

## 🛠️ Tech Stack

- **Framework**: Laravel 13.x (PHP 8.3)
- **Database**: MySQL 8 (`kost_trini`) — data dummy `database/kost_trini.sql` untuk repo bersama; data survei asli `database/kost_trini_real.sql` hanya disimpan lokal dan di-ignore Git. SQLite hanya dipakai untuk test.
- **Nama Tabel**: semua tabel aplikasi memakai nama **tunggal** (tidak memakai pluralisasi otomatis Laravel) dan ditulis eksplisit lewat `protected $table` di tiap model.
- **Frontend**: Bootstrap 5.3, FontAwesome 6, Google Fonts (Plus Jakarta Sans & Inter)
- **Template Engine**: Laravel Blade

---

## 🗄️ Database (`kost_trini`)

Project ini dapat memakai data dummy (`database/kost_trini.sql`) atau data survei lapangan asli (`database/kost_trini_real.sql`). File data survei asli **tidak ikut ke Git** (sudah di `.gitignore`) karena memuat nama, alamat, dan nomor WhatsApp pemilik kost; bagikan file itu secara terpisah bila tim memerlukannya.

1. Buka **phpMyAdmin** Laragon.
2. Pilih menu **Import**, lalu pilih salah satu file:
   ```text
   database/kost_trini.sql          # data dummy untuk repo bersama
   database/kost_trini_real.sql     # data survei asli (hanya di komputer lokal)
   ```
3. Pastikan `.env` berisi:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kost_trini
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Jalankan migrasi dan import data ke tabel Laravel:
   ```bash
   php artisan migrate --seed
   ```
5. Akun lokal yang dibuat oleh seeder:
   - Admin: `admin@kosdedor.test` / `password123`
   - Pengguna: `pengguna@kosdedor.test` / `password123`
   - Pemilik: `pemilik1@kosdedor.test` dst. (sesuai jumlah pemilik pada data SQL) / `password123`

Catatan: database `kost_trini` menyimpan tabel legacy hasil survei (`legacy_kost`, `fasilitas`, `kost_fasilitas`, serta `admin_users` yang tidak dipakai aplikasi Laravel dan tidak berisi akun default) sebagai sumber data, sekaligus tabel aplikasi Laravel dengan nama tunggal berikut:

| Model | Tabel | Isi |
|---|---|---|
| `User` | `user` | Akun pengguna, pemilik kost, dan admin |
| `Kost` | `kost` | Data kost |
| `Kamar` | `kamar` | Kamar milik tiap kost |
| `PengajuanMitra` | `pengajuan_mitra` | Pengajuan pemilik kost baru |
| `PesanNego` | `pesan_nego` | Pesan negosiasi ke pemilik |
| `KendalaPengguna` | `kendala_pengguna` | Laporan kendala dari pengguna |
| `Booking` | `booking` | Pesanan kamar: penyewa, kamar, durasi, harga sewa, DP, status, batas bayar |
| `Payment` | `payment` | Transaksi pembayaran Midtrans: `order_id`, `transaction_id`, metode, nominal, status |
| `PaymentLog` | `payment_log` | Riwayat webhook Midtrans yang masuk |

Status kamar: `Tersedia` → `Dipesan` → `Penuh` (kembali `Tersedia` jika booking kedaluwarsa/ditolak/refund).

Status booking: `pending_payment`, `menunggu_konfirmasi`, `confirmed`, `completed`, `expired`, `cancelled`, `rejected`, `refunded`.

Status payment: `pending`, `paid`, `failed`, `expired`, `refunded`.

Karena nama tabelnya tidak mengikuti bawaan Laravel (`kosts`, `kamars`, `users`, dst.), setiap model mendefinisikan `protected $table` secara eksplisit. Untuk database yang sebelumnya sudah terlanjur memakai nama jamak, migration `2026_12_16_000001_rename_tables_to_singular.php` otomatis mengganti nama tabelnya tanpa menghapus data (dan memindahkan tabel legacy `kost` lama menjadi `legacy_kost` agar tidak bentrok).

> **Penting:** jangan menjalankan `php artisan migrate:fresh` pada database `kost_trini`, karena perintah itu menghapus seluruh tabel, termasuk tabel legacy sumber data real. Gunakan `php artisan migrate --seed`.

---

## ⚡ Panduan Menjalankan Proyek di Laragon

### Cara 1: Menggunakan Web Server Apache Laragon
1. Pastikan Laragon berstatus **Start All**.
2. Buka browser dan akses salah satu URL berikut:
   ```text
   http://localhost/PWEP-P-LANJUT-main/public
   ```
   atau cukup:
   ```text
   http://localhost/PWEP-P-LANJUT-main/
   ```

### Cara 2: Menggunakan Artisan Server
Di terminal proyek, jalankan:
```bash
php artisan serve
```
Lalu buka: `http://127.0.0.1:8000`

---

## 💳 Konfigurasi Midtrans Sandbox & Menjalankan Alur Booking

Semua kredensial Midtrans hanya disimpan di `.env` (tidak di-commit dan tidak ditulis di Blade/JavaScript). Isi nilai berikut dari **Midtrans Dashboard → Sandbox → Settings → Access Keys**:

```env
MIDTRANS_MERCHANT_ID=
MIDTRANS_CLIENT_KEY=isi-client-key-sandbox
MIDTRANS_SERVER_KEY=isi-server-key-sandbox
MIDTRANS_SIGNATURE_SECRET_KEY=isi-signature-secret-key
MIDTRANS_IS_PRODUCTION=false
```

Catatan penting:
- Ambil semua nilai dari dashboard **Midtrans Sandbox → Settings → Access Keys**. Pada dashboard terbaru, **Client Key** dapat berformat `Mid-client-...` dan **Signature Secret Key** berformat `Mid-server-...` (tanpa awalan `SB-`), sedangkan **Server Key** sandbox berawalan `SB-Mid-server-...`. Jangan menilai validitas key hanya dari awalan `SB-`; cocokkan selalu dengan yang tertampil di dashboard Sandbox.
- `MIDTRANS_CLIENT_KEY` dipakai di Snap.js; `MIDTRANS_SERVER_KEY` dan `MIDTRANS_SIGNATURE_SECRET_KEY` hanya dipakai di server (jangan taruh di Blade/JS).
- Sejak pembaruan Midtrans 28 Oktober 2026, `MIDTRANS_SIGNATURE_SECRET_KEY` dipisahkan dari Server Key untuk verifikasi signature webhook. Bila akun masih memakai skema lama, nilai kosong akan fallback ke `MIDTRANS_SERVER_KEY` (`config/midtrans.php`).
- Aturan nominal dapat diubah opsional di `.env` (default di `config/booking.php`):
  ```env
  BOOKING_DP_PERCENT=20
  BOOKING_PAYMENT_EXPIRY_MINUTES=30
  BOOKING_MAX_DURATION_MONTHS=12
  MIDTRANS_HTTP_TIMEOUT=20
  ```
  `MIDTRANS_HTTP_TIMEOUT` opsional (default 20 detik) untuk batas waktu request ke API Midtrans.
- **Webhook Midtrans**: atur *Payment Notification URL* di dashboard Midtrans Sandbox ke URL publik yang mengarah ke aplikasi lokal, misalnya memakai ngrok/Cloudflare Tunnel:
  ```text
  https://<url-publik-anda>/midtrans/webhook
  ```
  Untuk `php artisan serve` (`http://127.0.0.1:8000`), arahkan tunnel ke port tersebut. Route webhook sudah dikecualikan dari CSRF di `bootstrap/app.php`.
- **Scheduler**: jalankan perintah berikut di terminal terpisah selama demo agar booking `pending_payment` yang lewat 30 menit otomatis menjadi `expired` dan kamarnya lepas kembali menjadi `Tersedia`:
  ```bash
  php artisan schedule:work
  ```
  Untuk menjalankan pengecekan sekali secara manual:
  ```bash
  php artisan bookings:expire
  ```
  Di server produksi, cron cukup memanggil `php artisan schedule:run` setiap menit.
- **Pengujian otomatis**: `php artisan test` memakai SQLite in-memory dan `Http::fake`, sehingga tidak memanggil Midtrans asli maupun mengubah database `kost_trini`.

Alur demo singkat:
1. Masuk sebagai `pengguna@kosdedor.test` / `password123`, buka detail kost, pilih kamar `Tersedia`, lalu klik **Booking** dan isi form.
2. Di halaman status booking, klik **Bayar DP Sekarang** dan selesaikan pembayaran di Snap Sandbox.
3. Pastikan webhook dari Midtrans sudah diterima (butuh URL publik + Notification URL di dashboard), sehingga status booking berubah menjadi *Menunggu konfirmasi pemilik*.
4. Masuk sebagai pemilik kost terkait, buka **Dashboard Pemilik → Pesanan masuk**, lalu klik **Konfirmasi** (kamar menjadi `Penuh`) atau **Tolak**.
5. Bila ditolak, masuk sebagai `admin@kosdedor.test` / `password123`, buka **Transaksi & refund**, lalu klik **Proses Refund**.

---

## 📂 Struktur Utama Laravel

```text
app/
├── Http/Controllers/
│   ├── HomeController.php          # Beranda Tamu & Role Switcher
│   ├── KostController.php          # Pencarian & Detail Nego
│   ├── MitraController.php         # Form Pengajuan Mitra
│   ├── PemilikController.php       # Dashboard Pemilik Kost & konfirmasi booking
│   ├── AdminController.php         # Dashboard Admin RT 07 & refund DP
│   ├── BookingController.php       # Form, buat, dan status booking pengguna
│   ├── MidtransWebhookController.php # Verifikasi & proses webhook Midtrans
│   └── AuthController.php          # Login & Register
├── Services/
│   ├── BookingService.php          # Kunci kamar, buat booking, expire, lepas kamar
│   └── MidtransService.php         # Snap API, refund API, verifikasi signature
├── Models/
│   ├── Kost.php
│   ├── Kamar.php
│   ├── Booking.php
│   ├── Payment.php
│   ├── PaymentLog.php
│   ├── PengajuanMitra.php
│   ├── PesanNego.php
│   └── KendalaPengguna.php
database/
├── migrations/                     # Skema tabel database Kosdedor (nama tunggal)
└── seeders/                        # Seeder data Kos Melati, Anggrek, Dahlia, dll.
resources/views/
├── layouts/app.blade.php           # Layout dasar, navbar, footer & role bar
├── home.blade.php                  # Halaman Tamu (Hero, Board, Grid Kost, Kenapa Kosdedor)
├── booking/
│   ├── create.blade.php            # Form booking kamar & ringkasan DP
│   ├── index.blade.php             # Daftar "Booking saya"
│   └── show.blade.php              # Status booking, Snap.js, hitung mundur
├── kost/
│   ├── index.blade.php             # Daftar & filter pencarian kost
│   └── show.blade.php              # Detail kost, daftar kamar & form nego langsung
├── mitra/create.blade.php          # Form pengajuan jadi mitra pemilik kost
├── pemilik/dashboard.blade.php     # Dashboard kelola kamar, pesanan masuk & pesan nego
├── admin/dashboard.blade.php       # Dashboard admin verifikasi mitra, transaksi & kendala
└── auth/login.blade.php            # Tab login & register
```
