# 🏡 Kosdedor - Sistem Informasi Pencarian Kost RT 07 Trini (Laravel & Bootstrap)

> **Proyek Pemrograman Web Lanjut (Kelompok 5)**  
> Implementasi Desain UI/UX Figma: [KEL-5 / Kosdedor](https://www.figma.com/design/L3YmCBTSyTbDaOAVliLUUx/KEL-5)

Platform pencarian dan manajemen kost berbasis **Laravel 11** dan **Bootstrap 5.3** yang berfokus pada kawasan **RT 07 Trini, Sinduadi, Mlati, Kabupaten Sleman, D.I. Yogyakarta** (dekat kampus UTY).

---

## 🎨 Fitur Utama (Mengikuti Desain UI/UX Figma KEL-5)

1. **Role Switcher Simulator Bar (`div.demo`)**:
   - Di bagian paling atas web terdapat bar simulasi peran: **[Tamu]**, **[Pengguna]**, **[Pemilik kost]**, dan **[Admin]**.
   - Dosen atau pengguna dapat dengan mudah beralih perspektif peran dalam 1 klik.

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

5. **Dashboard Pemilik Kost (`/pemilik`)**:
   - Sapaan pemilik (*"Halo, Bu Sri. Kelola kamar Kos Melati di sini."*).
   - 4 Kartu Statistik: **Total kamar (12)**, **Kamar kosong (3)**, **Pesan nego baru (2)**, dan **Rating (4,6)**.
   - Tabel **Kamar Saya** (*A1, A2, B1*) dengan aksi 1-klik untuk toggle status (*Tandai penuh / Tandai tersedia*) dan modal tambah kamar baru.
   - Kotak **Pesan Masuk**: Membaca penawaran nego dari calon penghuni (*contoh: Rizky*) beserta tombol balas langsung ke WhatsApp.

6. **Dashboard Admin RT 07 (`/admin`)**:
   - 4 Kartu Statistik: **Kost terdaftar (6)**, **Menunggu verifikasi (2)**, **Pengguna (48)**, dan **Kendala masuk (1)**.
   - Tabel **Pengajuan Pemilik Kost**: Verifikasi calon mitra baru (*Pak Hadi - Kos Sakura, Bu Lestari - Kos Teratai*) dengan tombol **Setujui** atau **Tolak**.
   - Kotak **Kendala dari Pengguna**: Memantau laporan kendala (*contoh: Dina melaporkan harga berbeda*).

7. **Halaman Autentikasi (`/masuk`)**:
   - Tab *Masuk* dan *Daftar*.
   - Pilihan peran: *Pengguna*, *Pemilik kost*, dan *Admin*.

---

## 🛠️ Tech Stack

- **Framework**: Laravel 11.x (PHP 8.3)
- **Database**: SQLite (default zero-config) & MySQL (opsional via Laragon)
- **Frontend**: Bootstrap 5.3, FontAwesome 6, Google Fonts (Plus Jakarta Sans & Inter)
- **Template Engine**: Laravel Blade

---

## ⚡ Panduan Menjalankan Proyek di Laragon

### Cara 1: Menggunakan Web Server Apache Laragon
1. Pastikan Laragon berstatus **Start All**.
2. Buka browser dan akses salah satu URL berikut:
   ```text
   http://localhost/Pencarian%20Kost%20Trini/public
   ```
   atau cukup:
   ```text
   http://localhost/Pencarian%20Kost%20Trini/
   ```

### Cara 2: Menggunakan Artisan Server
Di terminal proyek, jalankan:
```bash
php artisan serve
```
Lalu buka: `http://127.0.0.1:8000`

---

## 📂 Struktur Utama Laravel

```text
app/
├── Http/Controllers/
│   ├── HomeController.php       # Beranda Tamu & Role Switcher
│   ├── KostController.php       # Pencarian & Detail Nego
│   ├── MitraController.php      # Form Pengajuan Mitra
│   ├── PemilikController.php    # Dashboard Pemilik Kost
│   ├── AdminController.php      # Dashboard Admin RT 07
│   └── AuthController.php       # Login & Register
├── Models/
│   ├── Kost.php
│   ├── Kamar.php
│   ├── PengajuanMitra.php
│   ├── PesanNego.php
│   └── KendalaPengguna.php
database/
├── migrations/                  # Skema tabel database Kosdedor
└── seeders/                     # Seeder data Kos Melati, Anggrek, Dahlia, dll.
resources/views/
├── layouts/app.blade.php        # Layout dasar, navbar, footer & role bar
├── home.blade.php               # Halaman Tamu (Hero, Board, Grid Kost, Kenapa Kosdedor)
├── kost/
│   ├── index.blade.php          # Daftar & filter pencarian kost
│   └── show.blade.php           # Detail kost & form nego langsung
├── mitra/create.blade.php       # Form pengajuan jadi mitra pemilik kost
├── pemilik/dashboard.blade.php  # Dashboard kelola kamar & pesan nego
├── admin/dashboard.blade.php    # Dashboard admin verifikasi mitra & kendala
└── auth/login.blade.php         # Tab login & register
```
