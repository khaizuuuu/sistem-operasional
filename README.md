# Sistem Operasional dan Administrasi Perusahaan

Aplikasi web operasional dan administrasi terintegrasi untuk satu perusahaan berbasis **Laravel 13**, **PHP 8.3+**, **MySQL 8 / MariaDB**, **Blade**, **Livewire 4**, **Bootstrap 5.3 & Bootstrap Icons**, dan **Queue Database**.

## Status Implementasi
- **Fase 1 (Selesai):** Inisialisasi Laravel 13, Livewire 4, Tailwind CSS v4, konfigurasi database, queue `database`, storage disk `private`, autentikasi, RBAC 5 role (`Super Admin`, `HR/Payroll`, `Gudang`, `Keuangan`, `Karyawan`), Policy per model, infrastruktur `activity_logs`, seeder pengguna awal, dan feature test.
- **Fase 2 (Selesai):** Migrasi seluruh 27 tabel sesuai ERD (`DECIMAL(15,2)`, enkripsi kolom sensitif `employees.{nik,npwp,bank_account}` dan `customers.npwp`), 27 model & relasi, 27 Policy per model, CRUD Master Data & Referensi Tarif (`MasterResource`), seeder master awal (`MasterDataSeeder`), dan feature test Fase 2.
- **Fase 3 (Selesai):** Modul HRIS lengkap (`EmployeeIndex`, `AttendanceIndex`, `LeaveRequestIndex`, `OvertimeIndex`) dengan isolasi data karyawan sendiri, check-in/check-out mandiri, alur persetujuan cuti & lembur, `HrisSeeder`, dan feature test Fase 3.
- **Fase 4 (Selesai):** Modul Payroll & Slip Gaji (`PayrollCalculator`, `PayslipService`, `SendPayslipJob`, `PayslipMail`, `DocumentController::payslip`, `PayrollIndex`), seeder tarif resmi (`TaxAndBpjsSeeder`: PPh 21 TER PP 58/2023, Pasal 17 UU 7/2021, PTKP PMK 101/PMK.010/2016, BPJS & plafon JP 2026), penguncian payroll disetujui, PDF ke storage privat + arsip otomatis `documents`, signed expiring URL, pengiriman email lewat queue + log & kirim ulang, dan feature test Fase 4.
- **Fase 5 (Selesai):** Modul Stok & Invoice (`InventoryService`, `InvoiceService`, `DocumentController::invoice`, `StockIndex`, `InvoiceIndex`, `InventoryAndInvoiceSeeder`) dengan transaksi database, nomor otomatis `INV/YYYYMM/XXXX`, pengurangan stok saat invoice terkirim & pengembalian saat dibatalkan, PDF invoice otomatis masuk arsip `documents`, pencatatan pembayaran (`sebagian`/`lunas`), dan feature test Fase 5.
- **Fase 6 (Selesai):** Modul Arsip Dokumen & Dashboard (`ArchiveIndex`, `DocumentController::download`, `Document::visibleTo`, `DocumentPolicy`, `DashboardIndex`) dengan unggah ke storage privat, kategori, pencarian, versi dokumen, indikator masa retensi, hak akses per role/pemilik, serta ringkasan gaji, stok menipis, dan piutang jatuh tempo pada Dashboard.
- **Fase 7 (Selesai):** Pembersihan temuan audit (penghapusan file/boilerplate tidak terpakai `welcome.blade.php`, `EnsureUserHasRole`, dan stub unit test, konsolidasi controller unduhan privat ke `DocumentController`, penyatuan pencatatan audit pada `ActivityLog::record`, trait bersama `ManagesApprovalRequests` untuk cuti/lembur, penyederhanaan `Document::scopeVisibleTo` & `ArchiveIndex::save`, penghapusan registrasi manual `Gate::policy` yang redundan), pengujian menyeluruh, pemeriksaan kode Pint, dan finalisasi dokumentasi.
- **Pembaruan Lanjutan UI, Autentikasi & Dokumentasi (Selesai):**
  - **Akun Demo Non-Produksi (`/login`):** panel masuk cepat per role via `UserSeeder::demoAccounts()` & `Login::loginDemo()` (`APP_ENV != production`).
  - **Migrasi Tampilan ke Bootstrap 5.3 & Bootstrap Icons:** konversi seluruh layout & 14 view Livewire (Vite bundle lokal `bootstrap` + `bootstrap-icons`, `UserRole::badgeClasses()`, `Paginator::useBootstrapFive()` + tema paginasi Livewire `bootstrap`).
  - **Navigasi Sidebar Dropdown & Toggleable:** seluruh kelompok modul (`HRIS`, `Payroll`, `Operasional`, `Arsip`, `Master Data`, `Referensi Tarif`, `Sistem`) dikelompokkan ke dropdown `<details class="sidebar-group">` dengan tombol `#sidebarToggle` (slide in/out di desktop & mobile, konten utama otomatis melebar, status tersimpan di `localStorage`).
  - **Panduan Penggunaan, Perancangan Sistem & Peta Modul:** dokumentasi cara pakai lengkap tiap fitur di [`PANDUAN-PENGGUNAAN.md`](PANDUAN-PENGGUNAAN.md), spesifikasi perancangan sistem lengkap (PRD, ERD, DFD Level 0/1, Use Case Diagram, Activity Diagram, Arsitektur Sistem, State & Sequence Diagram) di [`docs/README.md`](docs/README.md), serta pemetaan relasi kode-dokumen di [`graphify-out/GRAPH_REPORT.md`](graphify-out/GRAPH_REPORT.md).

## Prasyarat
- PHP `^8.3` (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `bcmath`)
- Composer `^2.x`
- MySQL 8 (atau MariaDB yang kompatibel)
- Node.js & npm

## Instalasi Lokal
1. Salin `.env.example` ke `.env` bila belum ada, lalu sesuaikan konfigurasi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
2. Pasang dependensi:
   ```bash
   composer install
   npm install
   npm run build
   ```
3. Generate key & jalankan migrasi + seeder:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```
4. Jalankan server pengembangan dan worker queue:
   ```bash
   php artisan serve
   php artisan queue:listen --tries=1
   ```

## Akun Uji Default (`UserSeeder`)
Kata sandi default seluruh akun seeder: `password`

| Role | Email |
| --- | --- |
| Super Admin | `superadmin@perusahaan.test` |
| HR/Payroll | `hr@perusahaan.test` |
| Gudang | `gudang@perusahaan.test` |
| Keuangan | `keuangan@perusahaan.test` |
| Karyawan | `karyawan@perusahaan.test` |

## Menjalankan Pengujian & Kualitas Kode
```bash
php artisan migrate:fresh --seed
npm run build
php artisan test
php vendor/bin/pint --test
```
