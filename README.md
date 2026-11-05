# Aplikasi Pengelolaan Barang — PT JMC Indonesia

| | |
|---|---|
| **Link Deployment (Live App)** | https://jmc-barang.infinityfreeapp.com |
| **Link Video Demo** | https://www.loom.com/share/8d2c2896b5be4bd68cd149db37ad0886 |
| **Repository** | https://github.com/andrieone/jmc-inventory-management |

Aplikasi pengelolaan barang masuk dengan hak akses **Admin** dan **Operator**, dibuat untuk Tes Teknis Fullstack Programmer (Level Medium).

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13 (PHP 8.3), Laravel Fortify (autentikasi) |
| Frontend | React 19 + TypeScript via Inertia.js v3, Tailwind CSS 4, Laravel Wayfinder |
| Database | MySQL 8 (PostgreSQL/MariaDB juga didukung) |
| Lainnya | OpenSpout (export Excel), Pest (testing), Vite |

## Akun Pengujian

Tersedia setelah menjalankan seeder (`php artisan migrate --seed`):

| Role | Username | Password |
|---|---|---|
| Admin | `administrator` | `Admin12345` |
| Operator | `operator01` | `Operator123` |
| Operator | `operator02` | `Operator123` |

## Fitur

| Modul | Admin | Operator |
|---|:-:|:-:|
| Login (username & password) | ✓ | ✓ |
| Barang Masuk | ✓ | ✓ |
| Master Data › Kategori | ✓ | |
| Master Data › Sub Kategori | ✓ | |
| Manajemen User | ✓ | |

**Barang Masuk**
- Paging 10 data per halaman.
- Filter Kategori, Sub Kategori (daftar menyesuaikan Kategori yang dipilih), dan Tahun.
- Pencarian berdasarkan asal barang atau sub kategori.
- Sorting berdasarkan tanggal, asal barang, dan total harga.
- Export Excel (.xlsx) sesuai filter dan kata kunci pencarian. Format kolom mengikuti tabel, dan sel data induk di-merge mengikuti baris item.
- Cetak Surat Barang Masuk per baris data (layout A4).
- Toggle status verifikasi dengan ikon centang hijau.
- Form tambah/ubah:
  - Operator: Admin memilih operator, Operator terkunci ke dirinya sendiri.
  - Kategori dan Sub Kategori bertingkat, dengan Batas Harga ditampilkan.
  - Lampiran doc/docx/zip.
  - Baris item dinamis (tombol + / x) dengan masking rupiah dan total otomatis.
- Validasi: total harga seluruh item tidak boleh melebihi Batas Harga sub kategori. Dicek di sisi klien dan server.

**Master Data & User**
- Form berbentuk popup modal, paging 10 data, dan pencarian.
- Kode kategori unik. Batas harga memakai masking ribuan.
- Manajemen User: filter Role, pencarian username/nama, Lock/Unlock user. User yang dikunci tidak bisa login dan langsung dikeluarkan bila sedang login.
- Validasi password: 8–100 karakter, mengandung huruf besar, huruf kecil, dan angka.

## Petunjuk Instalasi Lokal

Prasyarat: PHP 8.3 (ekstensi `pdo_mysql`, `zip`, `xml`), Composer 2, Node.js 22, dan MySQL 8 (misalnya melalui Laragon/XAMPP).

```bash
# 1. Clone repository
git clone https://github.com/andrieone/jmc-inventory-management.git
cd jmc-inventory-management

# 2. Install dependency
composer install
npm install

# 3. Siapkan environment
cp .env.example .env
php artisan key:generate
```

Buat database kosong bernama `jmc_inventory`, lalu sesuaikan koneksi di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jmc_inventory
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. Migrasi + data contoh (akun uji, kategori, sub kategori, barang masuk)
php artisan migrate --seed

# 5. Build aset frontend lalu jalankan
npm run build
php artisan serve
```

Buka `http://localhost:8000` dan login dengan salah satu akun di atas.

Untuk pengembangan dengan hot reload, jalankan `composer run dev` sebagai pengganti langkah 5.

## Menjalankan Test

```bash
php artisan test
```

Test memakai SQLite in-memory, jadi tidak membutuhkan database MySQL.

## Catatan & Asumsi

- **Tanggal** barang masuk adalah waktu data dibuat (`created_at`, zona waktu WIB). Filter Tahun memakai tanggal ini.
- **Penerima** pada tabel adalah operator yang dipilih di form.
- **Kode barang** dibuat otomatis dari kode kategori + nomor urut (mis. `ATK0001`). Nama barang yang sama dalam satu kategori memakai kode yang sama.
- **Hak akses data**: Operator hanya melihat dan mengelola data barang masuk miliknya. Admin melihat semua data.
- **Verifikasi** hanya dapat dilakukan oleh Admin. Operator hanya melihat statusnya.
- Kolom **Unit** pada contoh tampilan tidak memiliki sumber field di form, sehingga tidak ditampilkan.
- Saat mengubah user, password boleh dikosongkan untuk mempertahankan password lama.
- Kategori yang masih memiliki sub kategori, serta sub kategori/user yang sudah dipakai di data barang masuk, tidak dapat dihapus. Untuk user, gunakan fitur Lock.
- Lampiran disimpan di disk `local` (`storage/app/private/attachments`) dan hanya dapat diunduh oleh pemilik data atau Admin. Di hosting dengan filesystem sementara, gunakan volume persisten agar lampiran tidak hilang.
