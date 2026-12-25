# 06 — Arsitektur Sistem, State Diagram & Sequence Diagram

Dokumen ini melengkapi spesifikasi perancangan sistem dengan **arsitektur teknis aplikasi**, **diagram transisi status (*State Diagram*)**, **diagram sekuens (*Sequence Diagram*)** untuk proses kritis, serta **arsitektur keamanan dan penjaminan mutu**.

---

## 1. Arsitektur Sistem Berlapis (*Layered Architecture*)

Aplikasi dibangun menggunakan pola **Full-Page Livewire + Domain Services + Policy Authorization** di atas Laravel 13:

```mermaid
flowchart TB
  subgraph Client["Lapisan Presentasi (Browser & Vite Bundle)"]
    UI1["Bootstrap 5.3.9 + Bootstrap Icons 1.13.2"]
    UI2["App Shell Sidebar Collapsible (#appShell, #sidebarToggle, localStorage)"]
    UI3["14 View Livewire + Layout App & Guest"]
  end

  subgraph Web["Lapisan Routing, Controller & Livewire"]
    RT["routes/web.php (Middleware: guest, auth, signed, can:viewAny)"]
    LW["14 Komponen Livewire<br/>(Dashboard, HRIS, Payroll, Stock, Invoice, Archive, MasterResource, Users, Logs, Auth, Profile)"]
    DC["DocumentController & AuthenticatedSessionController"]
  end

  subgraph Security["Lapisan Keamanan & Otorisasi"]
    POL["27 Laravel Policies (RolePolicy + Isolasi Kepemilikan + Locking Guard)"]
    AUD["ActivityLog::record()"]
  end

  subgraph Domain["Lapisan Domain Services & Background Jobs"]
    SV1["PayrollCalculator (BPJS, TER PP 58/2023, Pasal 17 UU 7/2021)"]
    SV2["PayslipService + SendPayslipJob + PayslipMail"]
    SV3["InventoryService (Atomic Stock Movements & Anti-Negative Guard)"]
    SV4["InvoiceService (Auto Numbering INV/YYYYMM/XXXX, Stock & Payment Coupling)"]
    PDF["Barryvdh DomPDF (pdf.payslip & pdf.invoice)"]
  end

  subgraph Infra["Lapisan Penyimpanan & Infrastruktur"]
    DB[("MySQL 8 / MariaDB / SQLite<br/>(27 Tabel Domain + sessions + cache + jobs)")]
    PRIV[("Storage Disk 'private'<br/>storage/app/private (serve=false)")]
    MAIL[("Mail Driver (log / SMTP)")]
  end

  UI1 & UI2 --> UI3
  UI3 <--> RT
  RT --> LW
  RT --> DC
  LW --> POL
  DC --> POL
  LW --> Domain
  DC --> Domain
  LW --> AUD
  SV4 --> SV3
  SV2 & SV4 --> PDF
  Domain --> DB
  PDF --> PRIV
  DC --> PRIV
  SV2 --> MAIL
  AUD --> DB
```

### Karakteristik Antarmuka Pengguna (`layouts/app.blade.php`, `resources/css/app.css`, `resources/js/app.js`)
- Seluruh halaman setelah login memakai shell Bootstrap 5 dengan navbar sticky di atas, sidebar kiri selebar `260px` (`--sidebar-width: 260px`) berisi Dashboard + 7 kelompok `<details class="sidebar-group">` (*HRIS, Payroll, Operasional, Arsip, Master Data, Referensi Tarif, Sistem*), dan tombol `#sidebarToggle`.
- Pada desktop (`>= 768px`), state tersembunyi (`.sidebar-collapsed`) menggeser sidebar keluar dengan margin negatif sehingga `<main>` melebar otomatis; preferensi disimpan ke `localStorage` (`sidebar_collapsed`).
- Pada mobile (`< 768px`), sidebar tampil sebagai drawer geser dengan `#sidebarBackdrop`, tombol `#sidebarClose`, dan dukungan penutupan tombol `Escape`.

---

## 2. State Transition Diagrams (`stateDiagram-v2`)

### A. Siklus Status Cuti & Lembur (`leave_requests`, `overtimes`)
```mermaid
stateDiagram-v2
  [*] --> pending : Pengajuan dibuat (karyawan / HR)
  pending --> disetujui : HR atau Super Admin menyetujui
  pending --> ditolak : HR atau Super Admin menolak
  pending --> [*] : Dihapus oleh pemilik atau HR/Super Admin
  disetujui --> [*] : Terkunci final
  ditolak --> [*] : Terkunci final
```

### B. Siklus Status Periode & Baris Payroll (`payroll_periods`, `payrolls`)
```mermaid
stateDiagram-v2
  [*] --> draft : HR/Admin membuat periode (month, year)
  draft --> draft : Hitung / Hitung Ulang (PayrollCalculator)
  draft --> disetujui : Setujui & Kunci (DB transaction + PDF slip otomatis ke Arsip)
  disetujui --> dibayar : Tandai Dibayar (markPaidPeriod)
  note right of disetujui
    PayrollPeriodPolicy & PayrollPolicy
    memblokir update/delete saat status != draft
  end note
```

### C. Siklus Status Invoice (`invoices`)
```mermaid
stateDiagram-v2
  [*] --> draft : InvoiceService::createDraft (INV/YYYYMM/XXXX)
  draft --> draft : Ubah draft / Hapus draft
  draft --> terkirim : Kirim (kurangi stok atomik + buat PDF arsip)
  draft --> batal : Batalkan draft (tanpa mutasi stok)
  terkirim --> sebagian : Catat bayar (0 < terbayar < total)
  terkirim --> lunas : Catat bayar (terbayar >= total)
  terkirim --> batal : Batalkan (hanya jika 0 pembayaran; kembalikan stok 'in')
  sebagian --> lunas : Catat pelunasan (terbayar >= total)
  sebagian --> sebagian : Catat cicilan lanjutan
```

### D. Status Pengiriman Slip Gaji (`payslip_deliveries`) & Retensi Arsip (`Document::retentionStatus`)
```mermaid
stateDiagram-v2
  [*] --> queued : SendPayslipJob::dispatch()
  queued --> sent : PayslipMail berhasil terkirim (sent_at terisi)
  queued --> failed : Terjadi exception (pesan error dicatat)
  failed --> queued : Kirim ulang oleh HR/Super Admin
```

```mermaid
stateDiagram-v2
  [*] --> active : Sisa retensi > 90 hari
  active --> expiring : Memasuki <= 90 hari sebelum expires_at
  expiring --> expired : Tanggal sekarang > expires_at
```

---

## 3. Sequence Diagrams Alur Kritis

### A. Sequence: Perhitungan, Penguncian, Queue Slip & Unduhan Signed URL
```mermaid
sequenceDiagram
  autonumber
  actor HR as Staff HR / Payroll
  participant UI as PayrollIndex (Livewire)
  participant Calc as PayrollCalculator
  participant Service as PayslipService
  participant DB as MySQL / DB
  participant Priv as Disk 'private'
  participant Queue as Queue Worker (SendPayslipJob)
  actor Emp as Karyawan

  HR->>UI: Klik "Hitung / Hitung Ulang" pada periode draft
  UI->>Calc: generateForPeriod(period)
  Calc->>DB: Transaction + lockForUpdate(period) + Baca tarif TER/Pasal 17/PTKP/BPJS
  Calc->>DB: Simpan/perbarui payrolls & payroll_items (status=draft)
  UI-->>HR: Flash status selesai

  HR->>UI: Klik "Setujui & Kunci"
  UI->>DB: Transaction + lockForUpdate(period) -> update status='disetujui'
  loop Setiap Payroll dalam Periode
    UI->>Service: ensureArchivePdf(payroll, actor)
    Service->>Priv: Simpan PDF payslips/YYYY/MM/slip-{id}.pdf
    Service->>DB: Document::archiveGeneratedPdf (kategori 'Slip Gaji')
  end
  UI-->>HR: Periode terkunci & PDF slip masuk Arsip

  HR->>UI: Klik "Kirim Semua Slip (Queue)"
  UI->>DB: Create PayslipDelivery (queued) & dispatch SendPayslipJob
  Queue->>Service: signedDownloadUrl(payroll, 168 jam)
  Queue->>Emp: Kirim PayslipMail (lampiran PDF + signed URL)
  Queue->>DB: Update PayslipDelivery (status='sent', sent_at=now)

  Emp->>UI: Akses GET /payslips/{payroll}/download?signature=...
  Note over UI: Middleware 'auth' + 'signed' + Gate::authorize('view', payroll)
  UI->>Priv: Stream unduhan file PDF slip gaji
```

### B. Sequence: Pengiriman Invoice, Potong Stok & Pembatalan Pengembalian Stok
```mermaid
sequenceDiagram
  autonumber
  actor Fin as Staff Keuangan
  participant UI as InvoiceIndex (Livewire)
  participant InvSvc as InvoiceService
  participant StkSvc as InventoryService
  participant DB as MySQL / DB
  participant Priv as Disk 'private'

  Fin->>UI: Klik "Kirim" pada invoice draft
  UI->>InvSvc: send(invoice, user)
  InvSvc->>DB: Begin DB::transaction & lockForUpdate(invoice)
  InvSvc->>StkSvc: applyInvoiceMovements(invoice, 'out', user)
  StkSvc->>DB: lockForUpdate() semua produk terurut ID
  alt Stok produk mencukupi
    StkSvc->>DB: Insert stock_movements (type='out', source=Invoice)
    InvSvc->>DB: Update invoice status='terkirim'
    InvSvc->>Priv: Simpan PDF invoices/YYYY/MM/invoice-{id}.pdf
    InvSvc->>DB: Registrasi ke documents (kategori 'Invoice') & ActivityLog
    InvSvc-->>UI: Commit sukses -> flash berhasil dikirim
  else Stok kurang
    StkSvc-->>InvSvc: Throw RuntimeException
    InvSvc-->>DB: Rollback penuh (stok & invoice tetap seperti semula)
    InvSvc-->>UI: Tampilkan pesan error stok tidak mencukupi
  end

  opt Pembatalan Invoice Terkirim Tanpa Pembayaran
    Fin->>UI: Klik "Batal"
    UI->>InvSvc: cancel(invoice, user)
    InvSvc->>DB: Cek payments->isEmpty(), kembalikan stok applyInvoiceMovements('in'), update status='batal'
  end
```

---

## 4. Ringkasan Keamanan, Kepatuhan Data & Verifikasi Pengujian

| Aspek | Mekanisme Terverifikasi di Kode |
| --- | --- |
| **Enkripsi Data Pribadi (`at-rest`)** | `Employee::$casts` mengenkripsi `nik`, `npwp`, `bank_account`; `Customer::$casts` mengenkripsi `npwp`. |
| **Penyimpanan & Streaming Privat** | `config/filesystems.php` menetapkan disk `private` ke `storage/app/private` (`visibility: private`, `serve: false`). Unduhan selalu melewati `DocumentController` dengan pemeriksaan Policy dan middleware `signed` untuk tautan email slip gaji. |
| **Otorisasi Granular** | 27 Policy terpetakan otomatis pada setiap model; kegagalan otorisasi menghentikan aksi dengan `403`. |
| **Pencegahan Race Condition** | Operasi finansial dan stok mengunci baris target via `lockForUpdate()` dalam `DB::transaction()` (termasuk urutan penguncian `Product` berdasarkan ID untuk mencegah deadlock multi-item invoice). |
| **Verifikasi Terotomasi** | Seluruh skenario end-to-end diverifikasi dalam 9 berkas pengujian di `tests/Feature/` (`39 passed`, `360 assertions`) meliputi Auth & Demo, Infrastruktur, Skema 27 Tabel & Master, HRIS, Payroll TER/Pasal 17/BPJS, Stok & Invoice, Arsip & Dashboard, serta Manajemen User & RBAC. |
