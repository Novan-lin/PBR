# OmniDesk — Centralized Customer Service for Multi-Branch Businesses

**OmniDesk** adalah platform customer service multi-cabang untuk bisnis franchise, retail, makanan-minuman, dan bisnis dengan banyak outlet fisik. OmniDesk menyatukan antrean pesan dari berbagai kanal, membagi penugasan ke petugas cabang terkait, dan memantau performa respon tiap cabang secara terpusat.

---

## 1. Fitur Utama yang Telah Diimplementasikan (MVP P0)

- [x] **Autentikasi & Otorisasi Lengkap**:
  - Login dan logout berbasis session Laravel dengan proteksi brute force dan hashing kata sandi.
  - Role-based Access Control (RBAC): **Admin Pusat (Owner)**, **Manajer Cabang**, dan **Agen Customer Service**.
  - Deteksi dan pencegahan akses untuk akun non-aktif.
- [x] **Isolasi Tenant & Keamanan Multi-Tenant**:
  - Semua record database diikat aman dengan `organization_id`.
  - Backend validation & policy mencegah kebocoran data antar tenant (IDOR prevention).
- [x] **Dashboard Metrik Terpusat & Realtime**:
  - Penghitungan otomatis dari database: percakapan terbuka (*open*), menunggu (*pending*), selesai (*resolved*), dan belum ditugaskan (*unassigned*).
  - Rata-rata waktu respons pertama (*first response time*) dalam satuan menit.
  - Ringkasan performa dan rasio penyelesaian per cabang.
  - Log audit aktivitas operasional tim secara kronologis.
- [x] **Inbox Percakapan & Manajemen Thread**:
  - Filter interaktif: status (*open, pending, resolved, unassigned*), cabang, prioritas (*urgent, high, normal, low*), kanal, dan agen penanggung jawab.
  - Pencarian multi-kriteria (nama kontak, nomor telepon, email, subjek, isi pesan).
  - Urutan otomatis percakapan terbaru (*latest active first*) dengan pagination.
- [x] **Detail Thread & Composer Balasan**:
  - Visualisasi pesan yang membedakan pelanggan (kiri), agen (kanan), dan catatan internal (tengah dengan aksen kuning).
  - Composer balasan demo dengan fitur *quick canned replies* (template balasan cepat).
  - Pembaruan timestamp `last_message_at` dan `first_response_at` otomatis.
  - Penandaan status langsung saat mengirim pesan balasan.
- [x] **Penugasan Agen & Eskalasi Prioritas**:
  - Admin Pusat dan Manajer Cabang dapat menetapkan petugas penanggung jawab.
  - Agen CS dapat mengambil percakapan belum ditugaskan (*claim conversation*) di cabangnya sendiri.
  - Perubahan prioritas (*urgent, high, normal, low*) dengan badge visual yang konsisten.
- [x] **Manajemen Cabang (Khusus Owner)**:
  - CRUD cabang usaha dengan kode unik per organisasi.
  - Fitur *safe soft-delete* dan status aktif/non-aktif untuk menjaga integritas audit riwayat percakapan.
- [x] **Manajemen Tim & Hak Akses (Khusus Owner)**:
  - Penambahan dan pembaharuan anggota tim, penetapan role, dan batas cabang penugasan.
  - Proteksi anti-self-demotion agar akun owner tidak terkunci dari sistem.
- [x] **Direktori Kontak Pelanggan**:
  - Daftar kontak pelanggan dengan riwayat percakapan lintas cabang dalam organisasi yang sama.
- [x] **Laporan & Analitik Operasional**:
  - Laporan distribusi volume kanal, rasio status, tingkat urgensi masalah, serta tabel perbandingan kinerja antar cabang.
- [x] **Pengaturan Workspace & Transparansi Kanal**:
  - Halaman profil organisasi dan penampil status kanal simulasi.

---

## 2. Kredensial Akun Demo Lokal

> **PENTING**: Akun demo berikut hanya digunakan untuk pengujian dan evaluasi lokal (development). Jangan gunakan kredensial ini pada lingkungan produksi.

| Peran (Role) | Nama | Alamat Email | Kata Sandi | Batas Wilayah |
|---|---|---|---|---|
| **Admin Pusat / Owner** | Andi Rahman | `owner@kopikita.id` | `password` | Seluruh cabang organisasi Kopi Kita |
| **Manajer Cabang Semarang** | Siti Rahayu | `manager.semarang@kopikita.id` | `password` | Khusus Cabang Semarang (SMG) |
| **Manajer Cabang Solo** | Budi Santoso | `manager.solo@kopikita.id` | `password` | Khusus Cabang Solo (SLO) |
| **Agen CS Semarang** | Dimas Pratama | `agent.semarang@kopikita.id` | `password` | Antrean Cabang Semarang (SMG) |
| **Agen CS Solo** | Salsa Fitri | `agent.solo@kopikita.id` | `password` | Antrean Cabang Solo (SLO) |
| **Tenant 2 (Testing Isolasi)** | Dewi Lestari | `owner@rotienak.id` | `password` | Organisasi Roti Enak Nusantara |

*Tip: Halaman `/login` menyediakan tombol klik satu kali untuk mengisi kredensial demo secara otomatis.*

---

## 3. Persyaratan Sistem

- PHP 8.3 atau PHP 8.4 dengan ekstensi: `pdo`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`.
- Composer 2.x
- Node.js 18+ & npm
- MySQL / MariaDB (melalui Laragon, Herd, atau Docker)

---

## 4. Panduan Instalasi & Menjalankan Aplikasi

### Opsi A: Menggunakan Laragon (Windows)

1. Pastikan servis **Apache/Nginx** dan **MySQL** di Laragon sudah berjalan.
2. Buka terminal di direktori proyek `c:\laragon\www\PBR`.
3. Salin file environment:
   ```bash
   copy .env.example .env
   ```
4. Pastikan konfigurasi database di `.env` sesuai dengan MySQL Laragon:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=omnidesk
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Buat database bernama `omnidesk` di phpMyAdmin / HeidiSQL jika belum ada).*
5. Jalankan migrasi dan isi data demo (seeder):
   ```bash
   php artisan migrate:fresh --seed
   ```
6. Kompilasi asset frontend:
   ```bash
   npm.cmd run build
   ```
7. Buka browser pada URL virtual host Laragon:
   - `http://pbr.test` atau jalankan `php artisan serve` untuk akses via `http://127.0.0.1:8000`.

---

### Opsi B: Terminal Umum (CLI)

```bash
# 1. Install dependensi backend
composer install

# 2. Setup konfigurasi environment & app key
cp .env.example .env
php artisan key:generate

# 3. Jalankan migrasi dan seeder
php artisan migrate:fresh --seed

# 4. Install dependensi frontend dan build asset
npm install
npm run build

# 5. Jalankan server lokal
php artisan serve
```

---

## 5. Menjalankan Automated Tests

Aplikasi dilengkapi test suite komprehensif (PHPUnit) yang mencakup isolasi tenant, hak akses role, pembuatan pesan, klaim agen, dan kalkulasi metrik:

```bash
php artisan test
```

Hasil verifikasi:
```text
Pass: 25 tests, 69 assertions, 0 failures.
```

Kategori pengujian:
1. `AuthenticationTest`: Proteksi rute tamu, validasi login, penolakan akun non-aktif, dan logout.
2. `TenantIsolationTest`: Isolasi ketat data antar organisasi (percakapan, pesan, dan kontak).
3. `BranchRoleAuthorizationTest`: Larangan akses lintas cabang untuk manajer dan agen, serta proteksi halaman manajemen cabang/tim dari agen.
4. `ConversationOperationTest`: Validasi pesan kosong, penyimpanan pesan valid dan timestamp respons, penambahan catatan internal, claim agen, dan penolakan penugasan lintas cabang.
5. `DashboardMetricsTest`: Validasi keakuratan agregasi metrik untuk Owner dan pembatasan scope cabang untuk Manajer Cabang.

---

## 6. Keterbatasan & Status Integrasi Eksternal (Section 4.3)

Sesuai dokumen spesifikasi MVP:
- **Kanal WhatsApp Business Platform & Instagram Direct Messaging** saat ini beroperasi dalam **Mode Simulasi / Intake Manual Internal**.
- Pesan balasan agen disimpan langsung di basis data OmniDesk dan tidak dikirimkan ke server Meta/WhatsApp eksternal.
- Skema model `channels` dan `messages` telah disiapkan secara modular sehingga webhook WhatsApp Cloud API resmi dapat dipasang pada tahap produksi berikutnya (P1) tanpa perlu merombak arsitektur inbox.
