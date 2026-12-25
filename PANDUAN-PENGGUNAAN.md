# Panduan Penggunaan Aplikasi — Sistem Operasional dan Administrasi Perusahaan

Dokumen ini menjelaskan cara menjalankan sistem, daftar hak akses per role, serta langkah operasional lengkap untuk setiap fitur di aplikasi.

---

## Daftar Isi
1. [Persiapan & Menjalankan Aplikasi](#1-persiapan--menjalankan-aplikasi)
2. [Autentikasi, Akun Demo & Navigasi](#2-autentikasi-akun-demo--navigasi)
3. [Matriks Hak Akses per Role](#3-matriks-hak-akses-per-role)
4. [Dashboard (`/dashboard`)](#4-dashboard-dashboard)
5. [Modul HRIS (`/hris/...`)](#5-modul-hris-hris)
6. [Modul Payroll & Slip Gaji (`/payroll`)](#6-modul-payroll--slip-gaji-payroll)
7. [Modul Operasional — Stok & Invoice](#7-modul-operasional--stok--invoice)
8. [Modul Arsip Dokumen (`/archives`)](#8-modul-arsip-dokumen-archives)
9. [Master Data & Referensi Tarif (`/master/{resource}`)](#9-master-data--referensi-tarif-masterresource)
10. [Administrasi Sistem (`/users` & `/activity-logs`)](#10-administrasi-sistem-users--activity-logs)

---

## 1. Persiapan & Menjalankan Aplikasi

1. Pastikan file `.env` sudah mengarah ke database lokal (`DB_CONNECTION=mysql`, `DB_DATABASE=sistem_operasional`) serta konfigurasi:
   - `FILESYSTEM_DISK=private` (berkas arsip, slip gaji, dan PDF invoice disimpan aman di `storage/app/private`, tidak dapat diakses langsung via URL publik).
   - `QUEUE_CONNECTION=database` (antrean pengiriman email slip gaji menggunakan tabel `jobs`).
2. Jalankan perintah berikut di terminal proyek bila memulai dari awal atau mereset data contoh:
   ```bash
   composer install
   npm install && npm run build
   php artisan migrate:fresh --seed
   ```
3. Jalankan server web dan worker antrean email secara bersamaan pada dua terminal terpisah:
   ```bash
   php artisan serve
   php artisan queue:listen --tries=1
   ```
   > **Catatan Email Lokal:** Secara bawaan `.env.example` memakai `MAIL_MAILER=log`. Saat `SendPayslipJob` berjalan lewat `queue:listen`, isi email dan tautan unduhan slip gaji dapat dilihat langsung di `storage/logs/laravel.log`.

---

## 2. Autentikasi, Akun Demo & Navigasi

### A. Masuk (`Login`) & Pengamanan Akun
- Akses `/login` (pengguna yang belum login otomatis diarahkan dari `/` atau rute terproteksi lainnya ke `/login`).
- **Cara Masuk Manual:** isi **Email** dan **Kata Sandi**, centang **Ingat saya** bila perlu, lalu klik **Masuk**.
- **Pembatasan Percobaan (Rate Limit):** jika gagal login berturut-turut sebanyak **5 kali**, sistem mengunci sementara percobaan dari kombinasi email + IP tersebut dan menampilkan hitungan mundur detik/menit.
- **Cara Masuk Cepat via Akun Demo (Khusus Non-Produksi):**
  - Selama `APP_ENV` bukan `production`, di bawah formulir `/login` tampil panel **Akun Demo** dengan kata sandi bawaan **`password`**.
  - Klik salah satu kartu role untuk langsung masuk sebagai akun tersebut:

| Role | Email Seeder | Sandi | Fokus Penggunaan |
| --- | --- | --- | --- |
| **Super Admin** | `superadmin@perusahaan.test` | `password` | Akses penuh seluruh modul, pengguna, kategori arsip, dan Activity Log |
| **HR/Payroll** | `hr@perusahaan.test` | `password` | HRIS, persetujuan cuti/lembur, perhitungan & penguncian payroll, tarif pajak/BPJS |
| **Gudang** | `gudang@perusahaan.test` | `password` | Manajemen supplier, produk, mutasi stok masuk/keluar/penyesuaian |
| **Keuangan** | `keuangan@perusahaan.test` | `password` | Pelanggan, pembuatan/pengiriman/pembatalan invoice, pencatatan pembayaran |
| **Karyawan** | `karyawan@perusahaan.test` | `password` | Profil kepegawaian sendiri, absensi mandiri, pengajuan cuti/lembur, slip gaji sendiri |

### B. Navigasi Navbar, Toggle Sidebar & Dropdown Menu
- **Tombol Toggle Sidebar (`≡` di kiri navbar atas):**
  - Klik tombol ikon garis tiga di sebelah kiri nama sistem untuk membuka atau menutup (*slide in/out*) sidebar.
  - Di **desktop (`>= 768px`)**, menyembunyikan sidebar akan menggesernya keluar ke kiri sehingga area konten utama otomatis melebar penuh; preferensi ini tersimpan di browser (`localStorage`).
  - Di **mobile (`< 768px`)**, sidebar muncul sebagai drawer dari kiri dan bisa ditutup via tombol `×`, mengetuk area gelap di luar sidebar, atau menekan tombol `Esc`.
- **Menu Dropdown Sidebar:** kelompok menu **HRIS**, **Payroll**, **Operasional**, **Arsip**, **Master Data**, **Referensi Tarif**, dan **Sistem** berbentuk dropdown collapsible yang hanya menampilkan menu sesuai izin role Anda, serta otomatis terbuka pada bagian halaman yang sedang aktif.

### C. Profil Saya (`/profile`) & Keluar
- Klik menu **Sistem → Profil Saya** untuk mengubah **Nama**, **Email**, atau **Kata Sandi** (`Kata Sandi Saat Ini`, `Kata Sandi Baru`, konfirmasi). Semua perubahan tercatat di Activity Log.
- Klik tombol **Keluar** di kanan navbar atas (atau di bagian atas drawer mobile) untuk mengakhiri sesi (`POST /logout`).

---

## 3. Matriks Hak Akses per Role

| Fitur / Modul | Super Admin | HR/Payroll | Gudang | Keuangan | Karyawan |
| --- | :---: | :---: | :---: | :---: | :---: |
| **Dashboard** | Penuh | Gaji + Arsip | Stok + Arsip | Gaji + Piutang + Arsip | Slip Sendiri + Arsip Sendiri |
| **HRIS — Karyawan** | CRUD | CRUD | Profil sendiri (jika terhubung) | Profil sendiri (jika terhubung) | Lihat data sendiri |
| **HRIS — Absensi, Cuti, Lembur** | Kelola & Setujui semua | Kelola & Setujui semua | Check-in/out & ajuan sendiri (jika terhubung) | Check-in/out & ajuan sendiri (jika terhubung) | Check-in/out & ajuan sendiri |
| **Payroll & Slip Gaji** | Hitung, Setujui/Kunci, Bayar, Kirim Email | Hitung, Setujui/Kunci, Bayar, Kirim Email | Lihat slip sendiri (jika punya profil pegawai) | Lihat rekap semua + slip sendiri | Lihat & unduh slip sendiri (`disetujui`/`dibayar`) |
| **Operasional — Stok Produk** | CRUD Mutasi | — | CRUD Mutasi | Lihat Produk | — |
| **Operasional — Invoice & Pembayaran** | CRUD, Kirim, Batal, Bayar | — | — | CRUD, Kirim, Batal, Bayar | — |
| **Arsip Dokumen** | Semua + Hapus semua | Pegawai/Slip + Umum non-Invoice | Unggah & lihat `Dokumen Operasional` | Unggah & lihat `Invoice` + `Dokumen Operasional` | Lihat arsip miliknya saja |
| **Master & Referensi Tarif** | CRUD seluruh 11 tabel | CRUD Dept, Jabatan, Komponen, Tarif Pajak/PTKP/BPJS | CRUD Supplier, Produk | Lihat Produk & Tarif; CRUD Pelanggan | Lihat Kategori Arsip |
| **Sistem — Pengguna & Logs** | CRUD Pengguna + Lihat Logs | Lihat daftar Pengguna saja | — | — | — |

---

## 4. Dashboard (`/dashboard`)

Halaman utama setelah login yang otomatis menyesuaikan ringkasan data berdasarkan hak akses akun:
- **Super Admin:** melihat **Ringkasan Gaji Terakhir** (total net pay & jumlah karyawan periode terakhir), **Stok Menipis** + daftar produk di bawah/sama dengan stok minimum, **Piutang Jatuh Tempo** + daftar invoice belum lunas melewati/tepat jatuh tempo, **Arsip Tersedia**, **Distribusi Pengguna per Role**, dan **5 Aktivitas Terbaru**.
- **HR/Payroll:** melihat **Ringkasan Gaji Terakhir**, **Arsip Tersedia**, **Total Pengguna**, serta **Distribusi Pengguna per Role**.
- **Gudang:** melihat kartu **Stok Menipis** berikut tabel **Daftar Produk Stok Menipis** dan **Arsip Tersedia**.
- **Keuangan:** melihat **Ringkasan Gaji Terakhir**, **Stok Menipis**, **Piutang Jatuh Tempo**, dan **Arsip Tersedia**.
- **Karyawan:** melihat **Slip Gaji Terakhir** (bila sudah ada payroll berstatus `disetujui` atau `dibayar`) serta **Arsip Tersedia**.

---

## 5. Modul HRIS (`/hris/...`)

### A. Data Karyawan (`/hris/employees`)
- **Untuk HR/Payroll & Super Admin:**
  - Gunakan kolom pencarian (nama, departemen, jabatan, PTKP) dan dropdown **Semua Departemen** untuk menyaring daftar.
  - Klik **+ Tambah Karyawan**: pilih **Akun Pengguna** opsional (1 akun hanya bisa terhubung ke 1 profil karyawan), pilih **Departemen** & **Jabatan**, isi **NIK** (wajib), **NPWP**, **Status PTKP** (`TK/0`–`K/3`), **No. Rekening**, **Gaji Pokok**, dan **Tanggal Bergabung**. Kolom `NIK`, `NPWP`, dan `No. Rekening` dienkripsi otomatis di database.
  - Di tabel, `NIK` ditampilkan tersamarkan (`mask`). Klik **Detail** untuk melihat nilai lengkap terdekripsi beserta seluruh profil kepegawaian.
  - Klik **Edit** untuk memperbarui data atau **Hapus** untuk menghapus rekaman karyawan.
- **Untuk Karyawan:** menu berubah menjadi **Profil Kepegawaian** dan hanya menampilkan catatan kepegawaian milik akun tersebut (tombol tambah/edit/hapus tidak tersedia).

### B. Absensi (`/hris/attendances`)
- **Cara Check-In / Check-Out Mandiri (Semua role yang memiliki data karyawan):**
  1. Buka **HRIS → Absensi**.
  2. Jika hari ini belum absen, klik tombol **Check-In Hari Ini** (mencatat jam saat ini & status `hadir`).
  3. Jika sudah check-in dan belum check-out, klik **Check-Out Hari Ini** untuk mencatat jam pulang.
  4. Setelah keduanya selesai, badge ringkasan jam masuk–pulang hari ini akan tampil.
- **Pengelolaan Admin/HR (`Super Admin`, `HR/Payroll`):**
  - Klik **+ Input Absensi** untuk menambah catatan absensi manual (memilih karyawan, tanggal, status `hadir`/`izin`/`sakit`/`cuti`/`alpha`, jam check-in & check-out). Sistem mencegah duplikasi absensi pada karyawan dan tanggal yang sama.
  - Gunakan **Edit** / **Hapus** serta filter pencarian nama, tanggal, dan status.

### C. Pengajuan Cuti (`/hris/leave-requests`)
- **Mengajukan Cuti:**
  1. Klik **+ Ajukan Cuti**.
  2. Admin/HR dapat memilih karyawan target; karyawan biasa otomatis memakai akunnya sendiri.
  3. Pilih **Jenis Cuti** (`tahunan`, `sakit`, `izin`, `melahirkan`, `lainnya`), isi **Tanggal Mulai** dan **Tanggal Selesai** (`>=` tanggal mulai), lalu klik **Kirim**. Status awal adalah `pending`.
- **Menyetujui / Menolak / Menghapus:**
  - `Super Admin` dan `HR/Payroll` melihat tombol **Setujui** (`disetujui`) dan **Tolak** (`ditolak`) pada pengajuan berstatus `pending`.
  - Pemohon hanya dapat menghapus pengajuannya sendiri selama status masih `pending`.

### D. Pengajuan Lembur (`/hris/overtimes`)
- **Mengajukan Lembur:** klik **+ Ajukan Lembur**, tentukan karyawan (untuk HR/Admin), **Tanggal**, dan **Durasi (Jam)** (`0.5` s.d. `12` jam), lalu klik **Kirim**.
- **Persetujuan & Hapus:** HR/Admin memproses tombol **Setujui** / **Tolak** pada status `pending`; pemohon bisa menghapus ajuan sendiri selama masih `pending`.

---

## 6. Modul Payroll & Slip Gaji (`/payroll`)

### A. Alur Pengelolaan Bulanan (`Super Admin` & `HR/Payroll`)
1. **Atur Komponen Gaji Karyawan:**
   - Klik **Komponen Karyawan**, pilih **Karyawan**, pilih **Komponen** (tunjangan/potongan dari Master Komponen Gaji), isi **Nominal**, lalu klik **Simpan**. Perubahan berlaku saat periode draft dihitung.
2. **Buat Periode Payroll:**
   - Klik **+ Periode Payroll**, masukkan **Bulan (1-12)** dan **Tahun**, lalu klik **Simpan**. Periode baru berstatus `draft` (kombinasi bulan & tahun harus unik).
3. **Hitung / Hitung Ulang Payroll:**
   - Pilih periode di dropdown **Periode**, lalu klik **Hitung / Hitung Ulang** (hanya tersedia saat status `draft`).
   - Kalkulator membaca tarif aktif dari database sesuai akhir bulan periode:
     - **Januari–November:** menghitung **PPh 21 TER** sesuai kategori `A/B/C` berdasarkan mapping PTKP karyawan.
     - **Desember:** menghitung **rekonsiliasi PPh 21 Pasal 17** setahun (Bruto pajak setahun dikurangi biaya jabatan 5% maks Rp6.000.000/thn + iuran JHT/JP karyawan setahun + PTKP, dikalikan lapisan progresif Pasal 17, lalu dikurangi PPh 21 yang telah dipotong pada Jan–Nov di tahun yang sama).
     - **BPJS:** menghitung bagian perusahaan & karyawan (`Kesehatan`, `JHT`, `JP`, `JKK`, `JKM`) lengkap dengan batas atas upah (`wage_cap`).
4. **Setujui & Kunci Periode:**
   - Periksa rincian tiap karyawan via tombol **Rincian**.
   - Bila sudah sesuai, klik **Setujui & Kunci**. Dalam satu transaksi database:
     - Status periode dan seluruh baris payroll berubah permanen ke `disetujui` (terkunci: tidak dapat dihitung ulang, diubah, atau dihapus).
     - Sistem membuat file PDF slip gaji tiap karyawan ke disk `private` (`payslips/YYYY/MM/slip-{id}.pdf`) dan mendaftarkannya otomatis ke **Arsip Dokumen** (kategori `Slip Gaji`, retensi default 5 tahun).
5. **Pembayaran & Pengiriman Email Slip Gaji:**
   - Klik **Tandai Dibayar** saat periode `disetujui` untuk mengubah status ke `dibayar`.
   - Klik **Kirim Email** per baris atau **Kirim Semua Slip (Queue)** / **Kirim Ulang Semua Slip** untuk menjadwalkan `SendPayslipJob`. Worker akan melampirkan PDF slip dan menyertakan **tautan unduhan bertanda tangan yang kedaluwarsa dalam 168 jam (7 hari)**. Status pengiriman (`QUEUED`, `SENT`, `FAILED`) terpantau pada kolom **Log Email** dan modal **Rincian**.

### B. Akses untuk Role Lain
- **Keuangan:** dapat memilih periode, meninjau seluruh baris payroll, membuka **Rincian**, dan mengunduh PDF slip bila diperlukan.
- **Karyawan / Pegawai Lain (`Slip Gaji Saya`):** hanya melihat slip miliknya yang sudah `disetujui` atau `dibayar`, melihat **Rincian**, serta mengunduh PDF melalui signed URL `/payslips/{payroll}/download`.

---

## 7. Modul Operasional — Stok & Invoice

### A. Manajemen Stok (`/inventory/stocks`) — *Super Admin & Gudang*
1. **Memantau Saldo & Peringatan Stok Minimum:**
   - Tabel atas menampilkan seluruh produk, **Stok Saat Ini** real-time (terakumulasi dari mutasi masuk, keluar, penyesuaian), **Stok Minimum**, dan badge `Aman` vs `Stok Menipis`.
   - Gunakan pencarian SKU/nama produk atau centang **Hanya stok menipis** untuk menyaring barang kritis.
2. **Mencatat Mutasi Stok:**
   - Klik **+ Catat Mutasi Stok** (atau tombol **Mutasi** pada baris produk), pilih **Produk** dan **Tipe**:
     - `Masuk (In)`: wajib qty `> 0`; dapat memilih **Supplier**.
     - `Keluar (Out)`: wajib qty `> 0`; sistem menolak jika stok tersisa tidak mencukupi.
     - `Penyesuaian (+/-)`: boleh bernilai positif maupun negatif selain `0`; hasil akhir tidak boleh membuat stok negatif.
   - Tentukan **Waktu Mutasi** lalu klik **Simpan**.
3. **Riwayat Mutasi:** tabel bawah menampilkan mutasi terbaru lengkap dengan tipe filter (`in`, `out`, `adjustment`) serta sumber mutasi (Manual, Supplier, atau `Invoice #id`).

### B. Invoice & Piutang (`/invoices`) — *Super Admin & Keuangan*
1. **Membuat Draft Invoice:**
   - Klik **+ Buat Invoice**, pilih **Pelanggan**, **Tanggal Terbit**, **Jatuh Tempo** (`>=` tanggal terbit), dan **PPN (%)**.
   - Pada bagian **Item Produk**, pilih produk (otomatis mengisi harga dasar produk, dapat disesuaikan), isi **Qty** (`>= 1`), gunakan **+ Tambah Baris** bila lebih dari satu barang, lalu klik **Simpan Draft**. Nomor invoice terbentuk otomatis dengan format `INV/YYYYMM/XXXX`.
   - Selama berstatus `draft`, tombol **Edit** dan **Hapus** tersedia.
2. **Mengirim Invoice (`Kirim`):**
   - Klik **Kirim** pada invoice `draft`. Dalam satu transaksi database:
     - Stok seluruh item otomatis berkurang (`out`); pengiriman dibatalkan jika stok produk tidak mencukupi.
     - Status berubah menjadi `terkirim`.
     - PDF invoice otomatis dibuat ke disk `private` (`invoices/YYYY/MM/invoice-{id}.pdf`) dan dapat diunduh lewat `/invoices/{invoice}/download` serta masuk ke **Arsip Dokumen** (kategori `Invoice`, retensi default 10 tahun).
3. **Mencatat Pembayaran (`Detail` → `Catat Pembayaran`):**
   - Buka **Detail** pada invoice `terkirim` atau `sebagian`.
   - Isi **Nominal** (`> 0` dan tidak boleh melebihi sisa tagihan), pilih **Metode** (`Transfer Bank`, `Tunai`, `QRIS`, `Giro`), isi tanggal/jam bayar, lalu klik **Simpan Pembayaran**.
   - Status otomatis diperbarui menjadi `sebagian` (masih ada sisa) atau `lunas` (total bayar `>=` total tagihan).
4. **Membatalkan Invoice (`Batal`):**
   - Hanya tersedia pada invoice berstatus `draft` atau `terkirim` yang **belum memiliki pembayaran sama sekali**.
   - Jika invoice sebelumnya `terkirim`, pembatalan otomatis mengembalikan stok (`in`) dan mengubah status menjadi `batal`.

---

## 8. Modul Arsip Dokumen (`/archives`)

### A. Mengunggah & Mengelola Versi Dokumen
- **Hak Unggah:** `Super Admin`, `HR/Payroll`, `Gudang`, dan `Keuangan` (`Karyawan` hanya melihat & mengunduh).
- **Unggah Baru:** klik **+ Unggah Dokumen**, isi **Judul Dokumen**, pilih **Kategori** (menentukan masa retensi tahun), pilih berkas (`pdf, doc, docx, xls, xlsx, csv, png, jpg, jpeg`, maksimal `10 MB`), lalu klik **Unggah**.
- **Tambah Versi Baru (`+ Versi`):** pada dokumen yang boleh diperbarui, klik **+ Versi** dan unggah berkas baru; sistem otomatis menaikkan versi (`v1` → `v2` → ...) tanpa menghapus histori versi sebelumnya.
- **Hapus Dokumen:** hanya `Super Admin` (untuk semua dokumen termasuk arsip terikat `Payroll`/`Invoice`) atau pengunggah asli (untuk dokumen non-Payroll/non-Invoice). File fisik di disk `private` ikut dihapus bila tidak ada versi/rekaman lain yang merujuk path tersebut.

### B. Pencarian, Indikator Retensi & Isolasi Hak Akses
- Saring daftar arsip melalui kotak pencarian (judul/kategori), filter kategori, dan filter **Status Retensi**:
  - `Aktif` (hijau): sisa masa retensi `> 90` hari.
  - `Segera Berakhir` (kuning): sisa masa retensi `<= 90` hari.
  - `Melewati Retensi` (merah): sudah melewati tanggal kedaluwarsa kategori.
- **Aturan Visibilitas Otomatis:**
  - `Super Admin`: melihat semua arsip.
  - `HR/Payroll`: arsip miliknya, arsip terkait `Employee`/`Payroll`, serta dokumen umum selain kategori `Invoice`.
  - `Keuangan`: arsip miliknya, arsip terkait `Invoice`, serta dokumen berkategori `Invoice` atau `Dokumen Operasional`.
  - `Gudang`: arsip miliknya dan dokumen berkategori `Dokumen Operasional`.
  - `Karyawan`: hanya arsip slip gaji/pegawai miliknya sendiri dan dokumen yang diunggah sendiri.

---

## 9. Master Data & Referensi Tarif (`/master/{resource}`)

Seluruh tabel referensi dikelola melalui satu antarmuka seragam (`Cari`, `+ Tambah`, `Edit`, `Hapus`) sesuai izin masing-masing resource:

### A. Kelompok Master Data
| Menu | URL Slug | Isi & Catatan | Role Kelola (`Create/Update/Delete`) |
| --- | --- | --- | --- |
| **Departemen** | `/master/departments` | Nama departemen unik | Super Admin, HR/Payroll |
| **Jabatan** | `/master/positions` | Nama jabatan unik | Super Admin, HR/Payroll |
| **Komponen Gaji** | `/master/salary-components` | Nama, tipe (`earning`/`deduction`), flag `Kena PPh 21` | Super Admin, HR/Payroll |
| **Supplier** | `/master/suppliers` | Nama supplier & telepon | Super Admin, Gudang |
| **Produk** | `/master/products` | `SKU` unik, nama, satuan, harga jual, stok minimum | Super Admin, Gudang *(Keuangan: baca saja)* |
| **Pelanggan** | `/master/customers` | Nama, email, alamat, `NPWP` (terenkripsi & dimasking di tabel) | Super Admin, Keuangan |
| **Kategori Arsip** | `/master/document-categories` | Nama kategori unik & masa retensi (tahun) | Super Admin saja *(semua role: baca saja)* |

### B. Kelompok Referensi Tarif Pajak & BPJS
Seluruh input tarif pajak dan BPJS diisi menggunakan **rasio desimal** (contoh: `0.0025` untuk `0,25%` atau `0.05` untuk `5%`), dengan kolom **Berlaku Mulai (`effective_from`)** sehingga kalkulator payroll memilih aturan terbaru yang berlaku pada akhir bulan periode:

| Menu | URL Slug | Isi & Catatan | Role Baca / Ubah |
| --- | --- | --- | --- |
| **Tarif PPh 21 TER** | `/master/tax-ter-rates` | Kategori `A/B/C`, rentang bruto (`min_income`–`max_income`), tarif TER (PP 58/2023) | Baca: Super Admin, HR/Payroll, Keuangan · Ubah: Super Admin, HR/Payroll |
| **Lapisan Pasal 17** | `/master/tax-brackets` | Rentang PKP tahunan & tarif progresif 5%–35% (UU HPP) | Sama seperti di atas |
| **Tarif PTKP** | `/master/ptkp-rates` | Status (`TK/0`–`K/3`), kategori TER (`A/B/C`), nominal PTKP tahunan | Sama seperti di atas |
| **Tarif BPJS** | `/master/bpjs-rates` | Program (`Kesehatan`, `JHT`, `JP`, `JKK`, `JKM`), tarif perusahaan/karyawan, `wage_cap` | Sama seperti di atas |

---

## 10. Administrasi Sistem (`/users` & `/activity-logs`)

- **Manajemen Pengguna (`/users`):**
  - Cari pengguna berdasarkan nama/email dan saring berdasarkan role.
  - **Super Admin:** dapat menambah pengguna baru (`name`, `email`, `role`, `password`), mengedit role/kata sandi (kosongkan sandi bila tidak ingin diubah), serta menghapus pengguna **selain akun dirinya sendiri**.
  - **HR/Payroll:** hanya dapat melihat daftar akun pengguna tanpa tombol ubah/hapus.
- **Activity Log (`/activity-logs` — *Khusus Super Admin*):**
  - Menampilkan jejak audit aktivitas sistem (`auth.login`, `auth.logout`, `hris.*`, `payroll.*`, `inventory.*`, `invoice.*`, `archive.*`, `master.*`, `user.*`, `profile.*`) lengkap dengan waktu, pelaku, tipe/ID subjek, keterangan, dan IP address.
