# 05 — Activity Diagram Alur Bisnis Utama

Seluruh activity diagram disusun menggunakan model **swimlane** (*cross-functional flowchart*) untuk memperjelas tanggung jawab antara aktor pengguna, komponen antarmuka Livewire/Controller, Service Layer/Policy, dan penyimpanan data.

---

## 1. Activity Diagram — Autentikasi, Rate Limit 5x & Demo Login

```mermaid
flowchart TD
  subgraph Pengguna["Pengguna"]
    A1(["Mulai: Akses / atau /login"]) --> A2{"Klik Akun Demo atau Isi Form?"}
    A2 -- "Form Manual" --> A3["Input Email, Password, Remember Me & Klik Masuk"]
    A2 -- "Tombol Demo (Non-Prod)" --> A4["Klik Kartu Demo Role"]
    A9["Lihat Hitung Mundur Throttle / Error"]
    A13(["Masuk ke /dashboard"])
  end

  subgraph Sistem["Sistem (Login Livewire & Auth)"]
    B1{"APP_ENV == production?"}
    A4 --> B1
    B1 -- "Ya" --> B2(["Abort HTTP 404"])
    B1 -- "Tidak" --> B3{"Email Ada di UserSeeder::demoAccounts()?"}
    B3 -- "Tidak" --> B4(["Abort HTTP 403"])
    B3 -- "Ya" --> B5["Isi Email & Sandi Default 'password'"]
    A3 --> B6["Validasi Email & Password"]
    B5 --> B6
    B6 --> B7{"RateLimiter::tooManyAttempts >= 5?"}
    B7 -- "Ya" --> B8["Trigger Lockout Event & ValidationException"]
    B8 --> A9
    B7 -- "Tidak" --> B9{"Auth::attempt() Berhasil?"}
    B9 -- "Tidak" --> B10["RateLimiter::hit() & Tampilkan auth.failed"]
    B10 --> A9
    B9 -- "Ya" --> B11["Clear Limiter, session()->regenerate()"]
    B11 --> B12["ActivityLog::record('auth.login')"]
    B12 --> A13
  end
```

---

## 2. Activity Diagram — Absensi Mandiri & Pengajuan/Persetujuan Cuti–Lembur

```mermaid
flowchart TD
  subgraph Karyawan["Karyawan / Pegawai"]
    K1(["Buka Menu HRIS"]) --> K2{"Pilih Aktivitas"}
    K2 -- "Absensi Mandiri" --> K3["Klik Check-In Hari Ini"]
    K3 --> K4["Bekerja Harian"]
    K4 --> K5["Klik Check-Out Hari Ini"]
    K2 -- "Cuti / Lembur" --> K6["Isi Form Cuti (end >= start) / Lembur (0.5..12 jam)"]
    K6 --> K7["Kirim Pengajuan (status = pending)"]
    K7 --> K8{"Ingin Batalkan Saat Pending?"}
    K8 -- "Ya" --> K9["Klik Hapus Pengajuan Pending"]
    K8 -- "Tidak" --> K10(["Pantau Status di Daftar Sendiri"])
  end

  subgraph Sistem["Sistem (Attendance / Leave / Overtime)"]
    S1{"Cek User Memiliki Profil Employee?"}
    K3 --> S1
    S1 -- "Tidak" --> S2(["Abort 403: Belum Terhubung Data Karyawan"])
    S1 -- "Ya" --> S3{"Sudah Absen Tanggal Hari Ini?"}
    S3 -- "Ya" --> S4["Flash: Sudah Check-In Hari Ini"]
    S3 -- "Tidak" --> S5["Simpan Attendance (status='hadir', check_in=now)"]
    S5 --> S6["Catat ActivityLog hris.attendance.checked_in"]

    K5 --> S7{"Sudah Check-In & Belum Check-Out?"}
    S7 -- "Ya" --> S8["Update check_out=now & Log checked_out"]

    K7 --> S9["Simpan LeaveRequest / Overtime (pending) & Log Created"]
    K9 --> S10{"Policy Delete: status == pending & ownsEmployeeRecord?"}
    S10 -- "Ya" --> S11["Hapus Record & Catat Log Deleted"]
  end

  subgraph HR["Super Admin / HR/Payroll"]
    S9 --> H1["Tinjau Daftar Pengajuan Pending"]
    H1 --> H2{"Keputusan Persetujuan"}
    H2 -- "Setujui" --> H3["Klik Setujui (status = disetujui)"]
    H2 -- "Tolak" --> H4["Klik Tolak (status = ditolak)"]
    H3 --> H5["Catat ActivityLog & Notify Status"]
    H4 --> H5
  end
```

---

## 3. Activity Diagram — Siklus Payroll (TER Jan–Nov vs Pasal 17 Des), Penguncian & Queue Slip

```mermaid
flowchart TD
  subgraph HR["Super Admin / HR/Payroll"]
    P1(["Buka /payroll & Atur Komponen Gaji Pegawai"]) --> P2["Buat Periode Bulan & Tahun (status = draft)"]
    P2 --> P3["Klik Hitung / Hitung Ulang"]
    P6["Periksa Modal Rincian Gaji per Pegawai"]
    P7{"Hasil Sudah Benar?"}
    P7 -- "Perlu Revisi Komponen/Tarif" --> P1
    P7 -- "Sudah Sesuai" --> P8["Klik Setujui & Kunci"]
    P12["Klik Tandai Dibayar (opsional setelah disetujui)"]
    P13["Klik Kirim Email / Kirim Semua Slip (Queue)"]
  end

  subgraph Calc["PayrollCalculator & PayslipService"]
    P3 --> C1["DB::transaction & lockForUpdate() Periode"]
    C1 --> C2{"Periode Masih Draft?"}
    C2 -- "Tidak" --> C3(["Tolak: Periode Sudah Terkunci"])
    C2 -- "Ya" --> C4["Ambil Tarif BPJS, PTKP & Pajak Aktif <= Akhir Bulan"]
    C4 --> C5["Hitung Gaji Pokok + Komponen + 5 Program BPJS"]
    C5 --> C6{"Bulan < 12?"}
    C6 -- "Ya (Jan–Nov)" --> C7["Hitung PPh 21 Tarif Efektif Rata-rata (TER A/B/C)"]
    C6 -- "Tidak (Desember)" --> C8["Rekonsiliasi PPh 21 Setahun Pasal 17 - PPh Jan..Nov"]
    C7 --> C9["Simpan payrolls + payroll_items & Log calculated"]
    C8 --> C9
    C9 --> P6

    P8 --> C10["Transaction: Update Status Periode & Payrolls = disetujui"]
    C10 --> C11["Render DomPDF Slip -> storage/app/private/payslips/..."]
    C11 --> C12["Registrasi Otomatis ke Tabel documents (Kategori Slip Gaji)"]
    C12 --> P12
    C12 --> P13
  end

  subgraph Worker["Queue Worker (SendPayslipJob)"]
    P13 --> W1["Buat PayslipDelivery (queued) & Dispatch Job ke Tabel jobs"]
    W1 --> W2["Worker Menjalankan SendPayslipJob::handle()"]
    W2 --> W3["Generate Signed URL (Berlaku 168 Jam / 7 Hari)"]
    W3 --> W4["Kirim PayslipMail + Lampiran PDF"]
    W4 --> W5{"Pengiriman Sukses?"}
    W5 -- "Ya" --> W6["Update Status = sent, sent_at = now()"]
    W5 -- "Tidak" --> W7(["Update Status = failed & Simpan error"])
  end
```

---

## 4. Activity Diagram — Stok Produk, Pengiriman/Pembatalan Invoice & Pembayaran Piutang

```mermaid
flowchart TD
  subgraph Keuangan["Keuangan / Super Admin"]
    I1(["Buka /invoices & Klik + Buat Invoice"]) --> I2["Pilih Pelanggan, Tanggal, PPN & Tambah Item Produk"]
    I2 --> I3["Simpan Draft (INV/YYYYMM/XXXX)"]
    I3 --> I4{"Aksi Lanjutan"}
    I4 -- "Ubah / Hapus" --> I5["Edit atau Hapus Draft Invoice"]
    I4 -- "Kirim Invoice" --> I6["Klik Kirim"]
    I4 -- "Batalkan Draft" --> I12["Klik Batal"]
    I8["Lihat Detail Invoice Terkirim / Sebagian"]
    I9{"Pilih Tindak Lanjut"}
    I9 -- "Bayar Tagihan" --> I10["Input Nominal (<= Sisa), Metode & Tanggal Bayar"]
    I9 -- "Batalkan (0 Pembayaran)" --> I12
  end

  subgraph Service["InvoiceService & InventoryService"]
    I6 --> S1["DB::transaction & lockForUpdate() Invoice + Produk Urut ID"]
    S1 --> S2{"Stok Semua Item Mencukupi?"}
    S2 -- "Tidak" --> S3(["Rollback: Throw RuntimeException Stok Kurang"])
    S2 -- "Ya" --> S4["Catat stock_movements (type='out', source=Invoice)"]
    S4 --> S5["Update Status Invoice = terkirim"]
    S5 --> S6["Render DomPDF -> private/invoices/... & Arsip documents"]
    S6 --> I8

    I10 --> S7{"0 < Nominal <= Sisa Tagihan?"}
    S7 -- "Tidak" --> S8(["Tolak: Nominal Invalid / Melebihi Sisa"])
    S7 -- "Ya" --> S9["Simpan Pembayaran & Hitung Total Terbayar"]
    S9 --> S10{"Total Terbayar >= Total?"}
    S10 -- "Ya" --> S11["Update Status = lunas"]
    S10 -- "Tidak" --> S12["Update Status = sebagian"]

    I12 --> S13{"Sudah Ada Pembayaran / Lunas?"}
    S13 -- "Ya" --> S14(["Tolak Pembatalan"])
    S13 -- "Tidak" --> S15{"Status Sebelumnya == terkirim?"}
    S15 -- "Ya" --> S16["Catat stock_movements Pengembalian (type='in')"]
    S15 -- "Tidak" --> S17["Update Status = batal"]
    S16 --> S17
  end
```

---

## 5. Activity Diagram — Unggah, Versioning, Akses & Hapus Arsip Dokumen

```mermaid
flowchart TD
  subgraph User["Pengguna Terautentikasi"]
    U1(["Buka /archives"]) --> U2{"Pilih Aksi"}
    U2 -- "Cari & Filter" --> U3["Filter Judul, Kategori & Status Retensi"]
    U2 -- "Unggah Baru (Non-Karyawan)" --> U4["Isi Judul, Pilih Kategori & File <= 10 MB"]
    U2 -- "Tambah Versi (+ Versi)" --> U5["Pilih File Baru untuk Dokumen Dasar"]
    U2 -- "Unduh Berkas" --> U6["Klik Unduh -> /archives/{id}/download"]
    U2 -- "Hapus Dokumen" --> U7["Klik Hapus"]
  end

  subgraph System["ArchiveIndex, DocumentPolicy & DocumentController"]
    U3 --> D1["Jalankan Document::visibleTo($user) & Evaluasi retentionStatus()"]
    D1 --> D2["Tampilkan Badge: Aktif (>90h), Segera Berakhir (<=90h), Melewati Retensi"]

    U4 --> D3["Authorize create(Document) & Validasi mimes + max:10240"]
    U5 --> D4["Authorize update($base) & resolveNextVersion($base) -> max(version)+1"]
    D3 --> D5["Simpan File ke Storage::disk('private') & Record documents"]
    D4 --> D5
    D5 --> D6["ActivityLog::record('archive.document.*')"]

    U6 --> D7{"DocumentPolicy::view($user, $doc)?"}
    D7 -- "Ditolak" --> D8(["HTTP 403 Forbidden"])
    D7 -- "Diizinkan" --> D9["Stream Unduhan Berkas dari Disk Privat"]

    U7 --> D10{"Super Admin ATAU (Bukan Payroll/Invoice & Pengunggah Asli)?"}
    D10 -- "Tidak" --> D8
    D10 -- "Ya" --> D11["Catat Log Deleted, Hapus Baris & Hapus File Fisik Jika Tidak Direferensikan Lagi"]
  end
```
