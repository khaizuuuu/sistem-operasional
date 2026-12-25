# 01 — Product Requirements Document (PRD)

## 1. Ringkasan Eksekutif & Tujuan Produk
**Sistem Operasional dan Administrasi Perusahaan** adalah aplikasi web internal terintegrasi untuk satu perusahaan yang menyatukan pengelolaan sumber daya manusia (HRIS), penggajian otomatis berbasis regulasi perpajakan dan ketenagakerjaan Indonesia (Payroll PPh 21 TER, Pasal 17 UU HPP, PTKP, dan BPJS), distribusi slip gaji PDF via antrean email, kendali persediaan barang (Stok), penagihan piutang pelanggan (Invoice & Pembayaran), pengarsipan dokumen privat berretensi, serta pemantauan ringkasan operasional melalui dashboard adaptif per peran (*role-based*).

### Sasaran Utama Sistem
1. Menghilangkan pencatatan terpisah antara absensi/HRIS, perhitungan gaji & pajak, mutasi stok gudang, invoice keuangan, dan arsip dokumen.
2. Menjamin konsistensi data lintas modul lewat transaksi basis data atomik (`DB::transaction` + pessimistic locking `lockForUpdate`), misalnya saat pengiriman invoice memotong stok sekaligus mengarsipkan PDF atau saat persetujuan payroll mengunci perhitungan sekaligus membuat slip gaji PDF.
3. Menegakkan pemisahan wewenang dan privasi data sensitif (NIK, NPWP, nomor rekening, dan berkas privat perusahaan) melalui 5 role RBAC, 27 Laravel Policy, enkripsi kolom at-rest, dan penyimpanan non-publik (`storage/app/private`).

---

## 2. Ruang Lingkup & Stack Teknologi

| Lapisan | Teknologi & Versi Terpasang | Peran di Sistem |
| --- | --- | --- |
| **Backend Framework** | Laravel `^13.0` (`PHP ^8.3`) | Routing HTTP/Web, Eloquent ORM, Policy/Gate authorization, Validation, Signed URL, Encryption (`AES`), Queue worker |
| **UI & Komponen Reaktif** | Livewire `^4.0`, Blade, Bootstrap `^5.3.9`, Bootstrap Icons `^1.13.2`, Vite `^7.0.7` | Komponen full-page interaktif (`/login`, `/dashboard`, `/hris/*`, `/payroll`, `/inventory/stocks`, `/invoices`, `/archives`, `/master/*`, `/users`, `/activity-logs`, `/profile`) dengan sidebar collapsible & dropdown |
| **Basis Data** | MySQL 8 / MariaDB (SQLite didukung penuh pada environment uji) | Penyimpanan 27 tabel domain + tabel sistem (`sessions`, `cache`, `jobs`, `password_reset_tokens`) |
| **PDF Generator** | `barryvdh/laravel-dompdf ^3.1` | Pembuatan berkas PDF `pdf.payslip` dan `pdf.invoice` langsung ke disk `private` |
| **Queue & Email** | Laravel Queue driver `database` (`SendPayslipJob`, `PayslipMail`) | Pengiriman email slip gaji asinkron dengan lampiran PDF & tautan bertanda tangan (*signed expiring URL*) |
| **Pengujian & Code Style** | PHPUnit `^11.5`, Laravel Pint | 39 feature test suite (360 assertions) & standar PSR/Laravel Pint |

---

## 3. Pengguna Sistem & Hak Akses (`App\Enums\UserRole`)

Sistem memiliki tepat **5 peran** yang disimpan pada `users.role` (`string(30)`, default `karyawan`):

| Role (`enum value`) | Label UI | Badge Bootstrap | Fokus Wewenang Utama |
| --- | --- | --- | --- |
| `super_admin` | Super Admin | `text-bg-primary` | Kontrol penuh seluruh 27 model, 11 tabel master/tarif, manajemen akun pengguna (`/users`), Activity Log (`/activity-logs`), serta hapus semua arsip. |
| `hr_payroll` | HR/Payroll | `text-bg-success` | Mengelola HRIS (karyawan, absensi, persetujuan cuti/lembur), komponen gaji, periode payroll, perhitungan & penguncian gaji, pengiriman email slip, melihat daftar user (read-only), serta master HR/tarif pajak & BPJS. |
| `gudang` | Gudang | `text-bg-warning` | Mengelola master supplier & produk, mencatat mutasi stok (`in`, `out`, `adjustment`), melihat stok menipis di dashboard, serta mengunggah/melihat arsip berkategori `Dokumen Operasional`. |
| `keuangan` | Keuangan | `text-bg-info` | Mengelola master pelanggan, membuat/mengedit/mengirim/membatalkan invoice, mencatat pembayaran piutang, membaca rekap payroll & tarif pajak/produk, serta mengakses arsip `Invoice` dan `Dokumen Operasional`. |
| `karyawan` | Karyawan | `text-bg-secondary` | Mengakses profil kepegawaian miliknya sendiri, check-in/check-out mandiri, mengajukan/menghapus ajuan cuti & lembur saat `pending`, melihat & mengunduh slip gaji miliknya yang sudah `disetujui`/`dibayar`, serta membaca kategori arsip. |

### Ringkasan Matriks Policy (`RolePolicy` & Model Policies)
Setiap dari 27 model domain dilindungi oleh Policy di `app/Policies/`:
- **Isolasi Kepemilikan Karyawan (`Employee`, `Attendance`, `LeaveRequest`, `Overtime`, `Payroll`, `PayrollItem`, `PayslipDelivery`):** role non-HR hanya dapat melihat rekaman milik `user_id` mereka sendiri; pengajuan cuti/lembur milik sendiri hanya boleh dihapus saat status masih `pending`.
- **Immutability Transaksi:**
  - `PayrollPeriodPolicy` & `PayrollPolicy`: `update` dan `delete` ditolak apabila `status !== 'draft'`.
  - `InvoicePolicy`: `update` dan `delete` ditolak apabila `status !== 'draft'`; perubahan status memakai `transition` (`Super Admin`, `Keuangan`).
  - `StockMovementPolicy`: `update` dan `delete` selalu mengembalikan `false` (riwayat mutasi stok bersifat append-only).
- **Pembatasan User & Audit (`UserPolicy`, `ActivityLogPolicy`):** hanya `Super Admin` yang dapat membuat/mengubah/menghapus user (dan tidak boleh menghapus akunnya sendiri); hanya `Super Admin` yang dapat mengakses `/activity-logs`.

---

## 4. Kebutuhan Fungsional (`Functional Requirements`)

### FR-01: Autentikasi, Akun Demo, Profil & Navigasi Shell
- **FR-01.1:** Pengunjung belum terautentikasi pada `/` atau rute terlindungi diarahkan ke `/login`; pengguna terautentikasi pada `/` diarahkan ke `/dashboard`.
- **FR-01.2:** Validasi login memakai rate limit maksimal **5 percobaan gagal** per kombinasi `lowercase(email) + IP` (`RateLimiter::tooManyAttempts(..., 5)`), menerbitkan event `Lockout`, dan mencatat login/logout ke `activity_logs`.
- **FR-01.3:** Pada environment non-produksi (`!app()->isProduction()`), halaman `/login` menyediakan tombol masuk cepat **Akun Demo** (`UserSeeder::demoAccounts()`, kata sandi bawaan `password`); fitur ini menghasilkan HTTP `404` bila dipanggil di environment `production`.
- **FR-01.4:** Pengelolaan profil pribadi (`/profile`) memungkinkan perubahan `name`, `email`, dan `password` (dengan verifikasi `current_password`).
- **FR-01.5:** Shell aplikasi (`layouts/app.blade.php`) menyediakan navbar atas Bootstrap 5.3, tombol `#sidebarToggle` slide in/out (`localStorage`), dan 7 kelompok dropdown menu berbasis izin Policy (`HRIS`, `Payroll`, `Operasional`, `Arsip`, `Master Data`, `Referensi Tarif`, `Sistem`).

### FR-02: Dashboard Adaptif (`/dashboard`)
- Menampilkan KPI sesuai role login:
  - Ringkasan periode payroll terakhir (`total_employees`, `total_gross`, `total_pph21`, `total_net_pay`) untuk `Super Admin`, `HR/Payroll`, `Keuangan`.
  - Kartu `Slip Gaji Terakhir` berstatus `disetujui`/`dibayar` untuk role lainnya bila terhubung ke data karyawan.
  - Daftar & jumlah produk dengan stok saat ini `<= min_stock` (`Low Stock`) bila berhak melihat `Product`.
  - Daftar & total sisa piutang invoice berstatus `terkirim` atau `sebagian` dengan `due_date <= today` (`Overdue Invoices`).
  - Jumlah dokumen arsip yang dapat diakses pengguna (`Document::visibleTo($user)`).
  - Total akun pengguna, distribusi user per role, dan 5 entri `ActivityLog` terbaru (sesuai hak akses).

### FR-03: Modul HRIS (`/hris/*`)
- **FR-03.1 Karyawan (`/hris/employees`):** CRUD profil pegawai (`user_id` opsional & unik 1:1, `department_id`, `position_id`, `nik` wajib, `npwp`, `ptkp_status`, `bank_account`, `base_salary`, `join_date`), pencarian & filter departemen, serta masking nilai sensitif pada tabel dengan dekripsi penuh pada modal detail.
- **FR-03.2 Absensi (`/hris/attendances`):** Check-in & check-out mandiri harian (mencatat jam server & status `hadir`, mencegah duplikasi tanggal yang sama), serta input/edit/hapus manual status `hadir`, `izin`, `sakit`, `cuti`, `alpha` oleh HR/Super Admin.
- **FR-03.3 Cuti (`/hris/leave-requests`):** Pengajuan cuti (`tahunan`, `sakit`, `izin`, `melahirkan`, `lainnya`) dengan validasi `end_date >= start_date`, persetujuan/penolakan oleh HR/Super Admin saat `pending`, serta penghapusan ajuan `pending`.
- **FR-03.4 Lembur (`/hris/overtimes`):** Pengajuan lembur dengan durasi `0.5` s.d. `12` jam, alur `pending` → `disetujui` / `ditolak`, serta isolasi data per karyawan.

### FR-04: Modul Payroll & Slip Gaji (`/payroll`, `/payslips/{payroll}/download`)
- **FR-04.1:** Penetapan komponen gaji tunjangan/potongan per karyawan (`employee_salary_components`) dan pembuatan periode unik `(month, year)` berstatus awal `draft`.
- **FR-04.2 Perhitungan Otomatis (`PayrollCalculator`):**
  - Membaca tarif aktif terbaru di database berdasarkan `effective_from <= akhir_bulan_periode`.
  - Menghitung **5 program BPJS** (`Kesehatan`, `JHT`, `JP`, `JKK`, `JKM`) lengkap dengan batas atas upah (`wage_cap`). Premi `Kesehatan`, `JKK`, `JKM` yang ditanggung perusahaan menambah `Bruto Pajak`; iuran `JHT` & `JP` karyawan mengurangi penghasilan neto tahunan pada rekonsiliasi Pasal 17.
  - **Januari–November (`month < 12`):** menghitung **PPh 21 TER** sesuai kategori `A/B/C` hasil pemetaan `ptkp_rates.ter_category`.
  - **Desember (`month == 12`):** melakukan rekonsiliasi **PPh 21 Pasal 17** setahun (Bruto Pajak akumulasi tahun berjalan − Biaya Jabatan 5% maks Rp500.000/bulan aktif atau Rp6.000.000/tahun − Iuran JHT/JP Karyawan setahun − PTKP, dibulatkan ribuan ke bawah menjadi PKP, dikalikan tarif progresif Pasal 17, lalu dikurangi total PPh 21 masa Jan–Nov).
- **FR-04.3 Penguncian & Arsip Otomatis:** Aksi **Setujui & Kunci** mengubah periode dan seluruh payroll ke status `disetujui`, mencegah kalkulasi ulang/ubah/hapus, dan men-generate file PDF `payslips/YYYY/MM/slip-{id}.pdf` ke disk `private` serta mendaftarkannya ke tabel `documents` (kategori `Slip Gaji`, retensi default 5 tahun). Status kemudian dapat ditandai menjadi `dibayar`.
- **FR-04.4 Pengiriman Email Queue & Signed URL:** Mengantrekan `SendPayslipJob` (`payslip_deliveries` status `queued` → `sent`/`failed`), melampirkan PDF slip, dan menyertakan tautan unduhan sementara (`URL::temporarySignedRoute`) yang berlaku **168 jam (7 hari)** via route `/payslips/{payroll}/download` ber-middleware `signed`.

### FR-05: Modul Operasional — Stok & Invoice (`/inventory/stocks`, `/invoices`)
- **FR-05.1 Stok (`InventoryService`):** Mencatat mutasi `in`, `out`, dan `adjustment` (`qty != 0`), validasi anti-stok-negatif dengan row-locking `lockForUpdate()`, dan pemantauan produk di bawah `min_stock`.
- **FR-05.2 Invoice (`InvoiceService`):**
  - Penomoran otomatis `INV/YYYYMM/XXXX` di dalam transaksi DB.
  - Kalkulasi subtotal per item, pajak (`tax = subtotal * tax_rate / 100`), dan total.
  - Transisi `draft` → `terkirim`: memotong stok seluruh item secara atomik (`out`), mengarsipkan PDF `invoices/YYYY/MM/invoice-{id}.pdf` ke disk `private` & tabel `documents` (kategori `Invoice`, retensi default 10 tahun).
  - Pencatatan pembayaran bertahap (`Transfer Bank`, `Tunai`, `QRIS`, `Giro` via form UI): memvalidasi `0 < nominal <= sisa_tagihan` dan memperbarui status ke `sebagian` atau `lunas`.
  - Pembatalan (`batal`): hanya diizinkan bila belum ada pembayaran sama sekali; jika sebelumnya `terkirim`, otomatis mengembalikan stok (`in`).

### FR-06: Modul Arsip Dokumen (`/archives`, `/archives/{document}/download`)
- Unggah berkas dengan ekstensi tervalidasi (`pdf, doc, docx, xls, xlsx, csv, png, jpg, jpeg`, maks `10 MB` / `10240 KB`) ke `storage/app/private/archives/YYYY/MM/`.
- Pembuatan versi baru berurutan (`v1`, `v2`, ...) tanpa menimpa riwayat versi sebelumnya (`resolveNextVersion`).
- Penyaringan berdasarkan pencarian judul/kategori, filter kategori, dan filter status retensi (`Aktif` > 90 hari, `Segera Berakhir` <= 90 hari, `Melewati Retensi` > tanggal kedaluwarsa kategori).
- Isolasi akses per role dan kepemilikan melalui `Document::scopeVisibleTo()` dan streaming unduhan privat via `DocumentController::download()`.

### FR-07: Master Data & Referensi Tarif (`/master/{resource}`)
- Komponen tunggal terpadu (`MasterResource`) yang mengelola 7 tabel master (`departments`, `positions`, `salary-components`, `suppliers`, `products`, `customers`, `document-categories`) dan 4 tabel tarif regulasi (`tax-ter-rates`, `tax-brackets`, `ptkp-rates`, `bpjs-rates`), lengkap dengan aturan unik, enkripsi `customers.npwp`, dan logging `activity_logs`.

### FR-08: Administrasi Pengguna (`/users`) & Activity Log (`/activity-logs`)
- Manajemen akun oleh `Super Admin` (`create`, `edit`, `delete` dengan guard tidak boleh menghapus diri sendiri) dan pemantauan log audit lengkap dengan filter pencarian dan filter aksi.

---

## 5. Aturan Bisnis & Kebutuhan Non-Fungsional (`NFR`)

| Kode | Kategori | Spesifikasi Implementasi Aktual |
| --- | --- | --- |
| **NFR-01** | **Keamanan Data Sensitif** | Cast Laravel `encrypted` pada `employees.nik`, `employees.npwp`, `employees.bank_account`, dan `customers.npwp`. |
| **NFR-02** | **Keamanan Berkas** | Disk `private` mengarah ke `storage/app/private` dengan `visibility = private`, `serve = false`, `throw = true`; unduhan wajib melewati controller + `Gate::authorize` (dan middleware `signed` khusus slip gaji via email). |
| **NFR-03** | **Integritas Transaksional** | Seluruh mutasi keuangan/stok/gaji memakai tipe kolom `DECIMAL(15,2)` (rasio tarif `DECIMAL(7,4)`) dan dibungkus `DB::transaction` dengan `lockForUpdate()`. |
| **NFR-04** | **Auditabilitas** | Setiap aksi login, logout, ubah profil, HRIS, payroll, stok, invoice, arsip, master data, dan user terekam di `activity_logs` melalui `ActivityLog::record()` beserta `subject_type`, `subject_id`, `properties`, dan `ip_address`. |
| **NFR-05** | **Performa & Disiplin ORM** | `Model::preventLazyLoading()` dan `Model::preventSilentlyDiscardingAttributes()` diaktifkan pada non-produksi untuk mendeteksi N+1 query dan kesalahan mass-assignment sejak pengembangan. |
| **NFR-06** | **Kualitas & Pengujian** | Diwajibkan lulus seluruh suite feature test (`php artisan test`: 39 test / 360 assertions) dan pemeriksaan gaya kode `php vendor/bin/pint --test`. |
