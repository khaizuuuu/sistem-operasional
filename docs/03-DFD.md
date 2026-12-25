# 03 — Data Flow Diagram (DFD Level 0 & Level 1)

Dokumen ini memodelkan aliran data sistem dari batas konteks eksternal (**DFD Level 0**) hingga dekomposisi proses fungsional beserta penyimpanan datanya (**DFD Level 1**).

---

## 1. DFD Level 0 — Context Diagram

Diagram konteks berikut memperlihatkan seluruh **entitas eksternal** yang berinteraksi dengan **Proses 0: Sistem Operasional dan Administrasi Perusahaan**.

```mermaid
flowchart LR
  SA["Super Admin"]
  HR["HR / Payroll"]
  GD["Gudang"]
  KU["Keuangan"]
  KY["Karyawan"]
  SYS0(("0<br/>Sistem Operasional &<br/>Administrasi Perusahaan"))
  MAIL["Mail Server / Log &<br/>Storage Privat"]
  QW["Queue Worker<br/>(Database Jobs)"]

  SA -- "Kredensial, CRUD User, Master Data,<br/>Kategori Arsip, Permintaan Audit Log" --> SYS0
  SYS0 -- "Dashboard Penuh, Daftar User,<br/>Jejak Activity Log, Arsip" --> SA

  HR -- "Data Karyawan, Absensi, Keputusan Cuti/Lembur,<br/>Komponen Gaji, Tarif Pajak/BPJS, Hitung/Setujui Payroll" --> SYS0
  SYS0 -- "Rekap Payroll & PPh 21, Log Pengiriman Slip,<br/>Dashboard HR & Arsip Pegawai" --> HR

  GD -- "Data Supplier/Produk, Mutasi Stok<br/>(Masuk/Keluar/Penyesuaian), Unggah Dokumen Ops" --> SYS0
  SYS0 -- "Saldo Stok Real-time, Peringatan Stok Menipis,<br/>Riwayat Mutasi" --> GD

  KU -- "Data Pelanggan, Draft/Kirim/Batal Invoice,<br/>Pencatatan Pembayaran, Dokumen Invoice" --> SYS0
  SYS0 -- "Invoice PDF, Status Piutang & Jatuh Tempo,<br/>Rekap Gaji & Arsip Keuangan" --> KU

  KY -- "Login/Demo, Check-In/Out, Ajuan Cuti/Lembur,<br/>Permintaan Unduh Slip (Signed URL)" --> SYS0
  SYS0 -- "Profil Terdekripsi Sendiri, Status Ajuan,<br/>Slip Gaji PDF & Arsip Pribadi" --> KY

  SYS0 -- "Simpan/Baca PDF & Berkas Privat;<br/>Jadwalkan SendPayslipJob" --> QW
  QW -- "Bangkitkan Slip PDF + Signed URL,<br/>Kirim PayslipMail & Update Status Kirim" --> MAIL
```

---

## 2. DFD Level 1 — Dekomposisi Proses Utama (`1.0` – `7.0`)

```mermaid
flowchart TD
  %% Entitas Eksternal
  E_SA["Super Admin"]
  E_HR["HR / Payroll"]
  E_GD["Gudang"]
  E_KU["Keuangan"]
  E_KY["Karyawan"]
  E_QW["Queue Worker & Mailer"]

  %% Proses Level 1
  P1(("1.0<br/>Autentikasi, RBAC<br/>& Manajemen User"))
  P2(("2.0<br/>Pengelolaan HRIS<br/>(Pegawai, Absen, Cuti, Lembur)"))
  P3(("3.0<br/>Perhitungan Payroll,<br/>PPh 21, BPJS & Slip PDF"))
  P4(("4.0<br/>Manajemen Master &<br/>Mutasi Stok Gudang"))
  P5(("5.0<br/>Pengelolaan Invoice,<br/>Pembayaran & Piutang"))
  P6(("6.0<br/>Manajemen Arsip Privat<br/>& Versi Dokumen"))
  P7(("7.0<br/>Dashboard Adaptif<br/>& Audit Activity Log"))

  %% Data Stores
  D1[("D1: users")]
  D2[("D2: employees, departments, positions")]
  D3[("D3: attendances, leave_requests, overtimes")]
  D4[("D4: salary_components, employee_salary_components")]
  D5[("D5: payroll_periods, payrolls, payroll_items, payslip_deliveries")]
  D6[("D6: tax_ter_rates, tax_brackets, ptkp_rates, bpjs_rates")]
  D7[("D7: suppliers, products, stock_movements")]
  D8[("D8: customers, invoices, invoice_items, payments")]
  D9[("D9: document_categories, documents + Disk Private")]
  D10[("D10: activity_logs & jobs")]

  %% Aliran P1
  E_SA & E_HR & E_GD & E_KU & E_KY -- "Login / Edit Profil / CRUD User" --> P1
  P1 <--> D1
  P1 -- "Catat auth.* / user.* / profile.*" --> D10

  %% Aliran P2
  E_HR & E_KY -- "Data Pegawai, Check-In/Out, Ajuan & Approval" --> P2
  P2 <--> D2
  P2 <--> D3
  P2 -- "Catat hris.*" --> D10

  %% Aliran P3
  E_HR -- "Tarif, Komponen Gaji, Hitung/Setujui/Bayar, Kirim Email" --> P3
  D2 -- "Gaji Pokok & PTKP Terdekripsi" --> P3
  D4 -- "Tunjangan & Potongan Pegawai" --> P3
  D6 -- "Tarif TER, Pasal 17, PTKP, BPJS Aktif" --> P3
  P3 <--> D5
  P3 -- "Arsip Otomatis Slip PDF" --> D9
  P3 -- "Dispatch SendPayslipJob" --> D10
  D10 --> E_QW
  E_QW -- "Baca Slip & Signed URL, Update Delivery Status" --> D5
  E_KY -- "Akses Signed URL Unduh Slip" --> P3

  %% Aliran P4
  E_GD & E_SA -- "Master Produk/Supplier & Mutasi In/Out/Adjustment" --> P4
  P4 <--> D7
  P4 -- "Catat inventory.* / master.*" --> D10

  %% Aliran P5
  E_KU & E_SA -- "Master Pelanggan, Draft/Kirim/Batal Invoice, Bayar" --> P5
  P5 <--> D8
  P5 -- "Apply Invoice Out/In Atomik" --> D7
  P5 -- "Arsip Otomatis Invoice PDF" --> D9
  P5 -- "Catat invoice.*" --> D10

  %% Aliran P6
  E_SA & E_HR & E_GD & E_KU & E_KY -- "Unggah, Versi Baru, Cari, Unduh/Hapus Arsip" --> P6
  P6 <--> D9
  P6 -- "Catat archive.*" --> D10

  %% Aliran P7
  P7 -- "Query KPI Sesuai Policy & Scope" --> D1
  P7 -- "Query Summary Payroll & Delivery" --> D5
  P7 -- "Query Low Stock" --> D7
  P7 -- "Query Overdue Receivables" --> D8
  P7 -- "Query Accessible Documents Count" --> D9
  P7 -- "Baca Jejak Audit" --> D10
  P7 --> E_SA & E_HR & E_GD & E_KU & E_KY
```

---

## 3. Kamus Data Proses & Penyimpanan (`D1` – `D10`)

| Proses / Store | Input Utama | Transformasi & Validasi Inti | Output & Efek Samping |
| --- | --- | --- | --- |
| **1.0 Auth & User** | Email, password, input demo role (non-prod), form user CRUD | Throttle 5x gagal login (`RateLimiter`), validasi role `UserRole`, proteksi self-delete pada `UserPolicy` | Sesi terautentikasi, data di `D1`, log `auth.*`/`user.*`/`profile.*` ke `D10` |
| **2.0 HRIS** | Biodata terenkripsi, timestamp check-in/out, tanggal cuti, jam lembur (`0.5..12`) | Enkripsi AES (`nik`, `npwp`, `bank_account`), unik `(employee_id, date)` absensi, filter `ownsEmployeeRecord` | Data di `D2` & `D3`, tampilan NIK bermasking di indeks, log `hris.*` |
| **3.0 Payroll** | `PayrollPeriod(month, year)`, `EmployeeSalaryComponent`, tarif `D6` | `PayrollCalculator`: BPJS + wage cap, TER Jan–Nov vs Pasal 17 Des; penguncian permanen saat `disetujui` | Baris `payrolls` + `payroll_items` (`D5`), PDF slip di `D9`, job antrean `D10`, email + signed URL 168 jam |
| **4.0 Stok** | Supplier, produk, tipe mutasi (`in`/`out`/`adjustment`), qty, waktu | Lock produk (`lockForUpdate`), tolak mutasi jika saldo akhir `< 0`, larangan ubah/hapus riwayat mutasi | Mutasi baru di `D7`, status `Aman` vs `Stok Menipis`, log `inventory.*` |
| **5.0 Invoice** | Customer, item produk (`qty`, `price`), `% PPN`, metode & nominal pembayaran | Penomoran `INV/YYYYMM/XXXX`, potong stok saat `terkirim`, tolak bayar melebihi sisa, kembalikan stok jika `batal` tanpa bayar | Rekaman `D8`, mutasi sumber `Invoice` di `D7`, arsip PDF invoice di `D9`, log `invoice.*` |
| **6.0 Arsip** | File maks `10 MB`, judul, kategori retensi, ID dokumen dasar | Verifikasi ekstensi, simpan ke disk `private`, naikkan counter `version`, filter `scopeVisibleTo($user)` | Metadata & binary file di `D9`, download response melalui `DocumentController` |
| **7.0 Dashboard & Audit** | Konteks akun user login, kata kunci log & filter action | Gate check per metrik (`canViewPayrollSummary`, `viewAny` Product/Invoice/User/ActivityLog) | Ringkasan KPI role-specific pada `/dashboard` dan tabel audit pada `/activity-logs` |
