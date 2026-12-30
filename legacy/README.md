# Legacy PHP (diarsipkan)

Folder ini berisi kode versi lama sebelum aplikasi dipindah ke Laravel:
`admin/`, `includes/`, `detail.php`, dan `setup.php`.

Kode tersebut **tidak dipakai lagi** oleh aplikasi:

- Memanggil `getDBConnection()` yang tidak pernah didefinisikan.
- Me-`require` `config/database.php` milik Laravel (berisi `env()`), sehingga
  muncul fatal error `Call to undefined function env()` bila dibuka langsung.
- Memakai tabel MySQL `legacy_kost` (nama lama sebelum diubah dari `kost`),
  `fasilitas`, dan `kost_fasilitas`, sedangkan aplikasi Laravel memakai tabel
  bernama tunggal `kost` dan `kamar`.

Folder ini ikut diblokir oleh `.htaccess` di root proyek, jadi tidak bisa
diakses lewat browser.
