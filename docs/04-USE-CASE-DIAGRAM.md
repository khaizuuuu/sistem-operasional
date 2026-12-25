# 04 — Use Case Diagram & Spesifikasi Use Case

Dokumen ini memodelkan interaksi antara **5 aktor pengguna (`UserRole`)** dan **aktor sistem sekunder (`Queue Worker`)** terhadap seluruh layanan aplikasi.

---

## 1. Use Case Diagram Sistem Keseluruhan

```mermaid
flowchart LR
  %% Aktor Utama
  SA(("Super Admin"))
  HR(("HR / Payroll"))
  GD(("Gudang"))
  KU(("Keuangan"))
  KY(("Karyawan"))
  QW(("Queue Worker"))

  subgraph SYS["Sistem Operasional & Administrasi Perusahaan"]
    direction TB

    subgraph AUTH["Autentikasi & Dashboard"]
      UC01(["UC-01: Login / Demo Login / Logout & Profil"])
      UC02(["UC-02: Lihat Dashboard Adaptif Role"])
      UC01_T(["Extend: Throttle Lockout 5x Gagal"])
    end

    subgraph HRIS["Modul HRIS"]
      UC03(["UC-03: Kelola Data Karyawan & Enkripsi NIK/NPWP"])
      UC04(["UC-04: Check-In / Check-Out Mandiri"])
      UC05(["UC-05: Kelola Absensi Manual"])
      UC06(["UC-06: Ajukan Cuti & Lembur"])
      UC07(["UC-07: Setujui / Tolak Cuti & Lembur"])
    end

    subgraph PAY["Modul Payroll & Slip Gaji"]
      UC08(["UC-08: Kelola Komponen Gaji & Periode Payroll"])
      UC09(["UC-09: Hitung Payroll PPh 21 TER / Pasal 17 & BPJS"])
      UC10(["UC-10: Setujui, Kunci & Tandai Dibayar"])
      UC11(["UC-11: Antrekan & Kirim Email Slip Gaji"])
      UC12(["UC-12: Unduh Slip Gaji PDF (Signed URL)"])
    end

    subgraph OPS["Modul Operasional — Stok & Invoice"]
      UC13(["UC-13: Catat Mutasi Stok In / Out / Adjustment"])
      UC14(["UC-14: Buat & Ubah Draft Invoice"])
      UC15(["UC-15: Kirim Invoice (Potong Stok + Arsip PDF)"])
      UC16(["UC-16: Catat Pembayaran & Batalkan Invoice"])
    end

    subgraph ARC["Modul Arsip, Master & Administrasi Sistem"]
      UC17(["UC-17: Unggah, Versi Baru, Cari & Unduh Arsip"])
      UC18(["UC-18: Kelola Master Data & Referensi Tarif"])
      UC19(["UC-19: Kelola Pengguna & Lihat Activity Log"])
      UC_LOG(["Include: Catat ActivityLog"])
      UC_PDF(["Include: Generate & Arsip PDF Privat"])
    end
  end

  %% Relasi Aktor
  SA & HR & GD & KU & KY --> UC01
  SA & HR & GD & KU & KY --> UC02
  UC01_T -. "<<extend>>" .-> UC01

  SA & HR --> UC03
  SA & HR --> UC05
  SA & HR --> UC07
  KY --> UC03
  SA & HR & GD & KU & KY --> UC04
  SA & HR & GD & KU & KY --> UC06

  SA & HR --> UC08
  SA & HR --> UC09
  SA & HR --> UC10
  SA & HR --> UC11
  KU --> UC12
  KY --> UC12
  SA & HR --> UC12
  QW --> UC11

  SA & GD --> UC13
  SA & KU --> UC14
  SA & KU --> UC15
  SA & KU --> UC16

  SA & HR & GD & KU --> UC17
  KY --> UC17
  SA & HR & GD & KU & KY --> UC18
  SA --> UC19
  HR --> UC19

  %% Include
  UC09 -. "<<include>>" .-> UC18
  UC10 -. "<<include>>" .-> UC_PDF
  UC15 -. "<<include>>" .-> UC13
  UC15 -. "<<include>>" .-> UC_PDF
  UC10 -. "<<include>>" .-> UC_LOG
  UC15 -. "<<include>>" .-> UC_LOG
  UC17 -. "<<include>>" .-> UC_LOG
```

> Catatan pemetaan aktor:
> - Aktor `Gudang`, `Keuangan`, dan `Karyawan` dapat melakukan `UC-04` dan `UC-06` **apabila akun memiliki relasi profil `Employee`** (`$user->employee()->exists()`).
> - `HR/Payroll` pada `UC-19` hanya memiliki izin lihat daftar pengguna (`UserPolicy::viewAny`), sedangkan mutasi user dan `ActivityLog` eksklusif untuk `Super Admin`.
> - Pada `UC-18`, hak tulis terbagi per resource: `Super Admin` (semua 11 resource), `HR/Payroll` (Departemen, Jabatan, Komponen Gaji, 4 Tarif Pajak/BPJS), `Gudang` (Supplier, Produk), `Keuangan` (Pelanggan).

---

## 2. Spesifikasi Detail Use Case Kritis

### UC-01 — Login, Demo Login & Perlindungan Rate Limit
| Atribut | Spesifikasi |
| --- | --- |
| **Aktor** | Semua pengguna (`Super Admin`, `HR/Payroll`, `Gudang`, `Keuangan`, `Karyawan`) |
| **Komponen & Policy** | `App\Livewire\Auth\Login`, `UserSeeder`, `AuthenticatedSessionController` |
| **Precondition** | Pengunjung belum terautentikasi (middleware `guest` pada `/login`). |
| **Alur Utama** | 1. Pengguna mengisi email & kata sandi (atau mengklik salah satu tombol **Akun Demo** jika `!app()->isProduction()`).<br>2. Sistem memeriksa limiter `<email>|<ip>` (< 5 percobaan).<br>3. `Auth::attempt()` memverifikasi kredensial.<br>4. Sistem mereset limiter, meregenerasi sesi, mencatat `auth.login` ke `ActivityLog`, dan mengarahkan ke `/dashboard`. |
| **Alur Alternatif / Eksepsi** | - **Gagal >= 5 kali:** sistem memicu event `Lockout` dan menampilkan pesan tunggu `auth.throttle` berisi sisa detik.<br>- **Demo di Production:** `loginDemo()` langsung membatalkan request dengan HTTP `404`. |

---

### UC-03 s.d. UC-07 — HRIS (Karyawan, Absensi, Cuti & Lembur)
| Atribut | Spesifikasi |
| --- | --- |
| **Aktor** | `Super Admin`, `HR/Payroll` (pengelola penuh); `Karyawan`/role lain berprofil pegawai (self-service) |
| **Komponen & Policy** | `EmployeeIndex`, `AttendanceIndex`, `LeaveRequestIndex`, `OvertimeIndex`, `ManagesApprovalRequests`, `EmployeePolicy`, `AttendancePolicy`, `LeaveRequestPolicy`, `OvertimePolicy` |
| **Aturan Bisnis Utama** | - NIK, NPWP, dan nomor rekening dienkripsi at-rest (`encrypted` cast) dan disamarkan (`mask()`) pada tabel daftar.<br>- Role non-HR hanya melihat datanya sendiri (`ownsEmployeeRecord`).<br>- Absensi harian menegakkan keunikan `(employee_id, date)`.<br>- Cuti (`tahunan`, `sakit`, `izin`, `melahirkan`, `lainnya`) mewajibkan `end_date >= start_date`; lembur mewajibkan `0.5 <= hours <= 12`.<br>- Persetujuan (`disetujui`/`ditolak`) hanya sah oleh HR/Super Admin saat status `pending`; pemilik ajuan hanya bisa menghapus saat masih `pending`. |

---

### UC-08 s.d. UC-12 — Payroll, Penguncian & Distribusi Slip PDF
| Atribut | Spesifikasi |
| --- | --- |
| **Aktor** | `Super Admin`, `HR/Payroll`, `Keuangan` (lihat rekap & unduh), `Karyawan` (lihat & unduh slip sendiri), `Queue Worker` |
| **Komponen & Service** | `PayrollIndex`, `PayrollCalculator`, `PayslipService`, `SendPayslipJob`, `PayslipMail`, `DocumentController::payslip` |
| **Precondition** | Data pegawai, PTKP, komponen gaji, serta tarif aktif (`tax_ter_rates`, `tax_brackets`, `ptkp_rates`, `bpjs_rates`) tersedia di database. |
| **Alur Utama** | 1. HR/Admin membuat `PayrollPeriod` (`draft`) dan memicu **Hitung Payroll**.<br>2. `PayrollCalculator::generateForPeriod()` mengambil tarif aktif `effective_from <= akhir_bulan`, menghitung BPJS + `Bruto Pajak`, memilih metode **PPh 21 TER** (bulan 1–11) atau **rekonsiliasi Pasal 17** (bulan 12), lalu menyimpan `payrolls` + `payroll_items` dalam transaksi.<br>3. Setelah diverifikasi, HR/Admin mengklik **Setujui & Kunci** (`status = disetujui`) → periode terkunci permanen oleh `PayrollPeriodPolicy`/`PayrollPolicy`, dan PDF slip otomatis diarsipkan ke `storage/app/private/payslips/YYYY/MM/slip-{id}.pdf`.<br>4. HR/Admin dapat menandai **Dibayar** (`status = dibayar`) serta mengirim/mengirim ulang email slip via `SendPayslipJob` berbekal tautan signed URL valid **168 jam (7 hari)**. |

---

### UC-13 s.d. UC-16 — Mutasi Stok & Siklus Penuh Invoice
| Atribut | Spesifikasi |
| --- | --- |
| **Aktor** | `Gudang` (stok), `Keuangan` (invoice & bayar), `Super Admin` (keduanya) |
| **Komponen & Service** | `StockIndex`, `InvoiceIndex`, `InventoryService`, `InvoiceService`, `DocumentController::invoice`, `InvoicePolicy`, `StockMovementPolicy` |
| **Alur Utama** | 1. Gudang mencatat mutasi `in`, `out`, atau `adjustment` dengan row-lock `Product::lockForUpdate()` (menolak hasil stok `< 0`).<br>2. Keuangan membuat draft invoice dengan nomor otomatis `INV/YYYYMM/XXXX` + item + PPN (%).<br>3. Saat Keuangan menekan **Kirim**, `InvoiceService::send()` dalam satu `DB::transaction` memotong stok tiap item (`applyInvoiceMovements(..., 'out')`), mengubah status ke `terkirim`, dan mengarsipkan PDF `invoices/YYYY/MM/invoice-{id}.pdf`.<br>4. Pembayaran dicatat via `recordPayment()` hingga status menjadi `sebagian` atau `lunas`. |
| **Alur Alternatif** | - **Stok kurang saat kirim invoice:** transaksi di-rollback utuh sehingga status tetap `draft` dan stok tidak berubah.<br>- **Pembatalan (`cancel()`):** diizinkan selama belum ada pembayaran; jika status sebelumnya `terkirim`, stok dikembalikan (`in`). |

---

### UC-17 — Manajemen Arsip & Retensi Dokumen Privat
| Atribut | Spesifikasi |
| --- | --- |
| **Aktor** | `Super Admin`, `HR/Payroll`, `Gudang`, `Keuangan`, `Karyawan` (lihat & unduh milik sendiri) |
| **Komponen & Policy** | `ArchiveIndex`, `DocumentController::download`, `Document::scopeVisibleTo`, `DocumentPolicy` |
| **Aturan Bisnis Utama** | - Unggah manual mendukung berkas maks `10 MB` (`pdf, doc, docx, xls, xlsx, csv, png, jpg, jpeg`) ke `storage/app/private/archives/YYYY/MM/`.<br>- Penambahan versi baru (`openNewVersion`) menaikkan `version` secara berurutan tanpa menimpa arsip lama.<br>- Penghapusan arsip otomatis yang terikat `Payroll` atau `Invoice` hanya diizinkan untuk `Super Admin`. |
