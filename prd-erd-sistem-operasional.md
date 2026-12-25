# Prompt PRD dan ERD: Sistem Operasional dan Administrasi (Laravel 13)

## Peran

Kamu senior Laravel developer yang membantu proyek skripsi saya. Buat dulu rencana per fase, tunggu persetujuan saya, baru menulis kode.

## Produk

Sistem web operasional dan administrasi untuk satu perusahaan.

## Stack

Laravel 13, PHP 8.3+, MySQL 8, Blade, Livewire, Tailwind CSS, queue database. Cek kompatibilitas setiap paket dengan Laravel 13 sebelum dipasang.

## Pengguna

Super Admin, HR/Payroll, Gudang, Keuangan, Karyawan.

## Fitur

1. **HRIS:** karyawan, departemen, jabatan, absensi, cuti, lembur.
2. **Payroll:** komponen gaji, periode, PPh 21 TER untuk Januari sampai November, tarif Pasal 17 di masa pajak terakhir, BPJS. Status draft, disetujui, dibayar.
3. **Slip gaji:** PDF, email lewat queue, tautan bertanda tangan yang kedaluwarsa, log pengiriman, kirim ulang.
4. **Arsip:** unggah, kategori, pencarian, versi, masa retensi, hak akses.
5. **Stok:** produk, supplier, masuk, keluar, penyesuaian, stok minimum.
6. **Invoice:** pelanggan, item, pembayaran, nomor otomatis, status draft, terkirim, sebagian, lunas, batal.
7. **Dashboard:** ringkasan gaji, stok menipis, piutang jatuh tempo.

## Aturan bisnis

- Invoice terkirim mengurangi stok, pembatalan mengembalikannya.
- PDF slip dan invoice otomatis masuk arsip.
- Payroll yang disetujui terkunci.
- Karyawan hanya bisa melihat datanya sendiri.

## Aturan teknis

- Tarif pajak, PTKP, dan BPJS disimpan di database dengan tanggal berlaku.
- Jangan mengarang angka tarif, minta tabel resmi dari saya.
- Uang memakai DECIMAL(15,2).
- Pakai transaksi database untuk payroll, stok, dan invoice.
- Enkripsi NIK, NPWP, dan nomor rekening. File disimpan di storage privat.
- Sediakan activity log, Policy per model, feature test, seeder, dan README.

## ERD

```mermaid
erDiagram
  users ||--o| employees : punya
  departments ||--o{ employees : berisi
  positions ||--o{ employees : dijabat
  employees ||--o{ attendances : mencatat
  employees ||--o{ leave_requests : mengajukan
  employees ||--o{ overtimes : lembur
  employees ||--o{ employee_salary_components : menerima
  salary_components ||--o{ employee_salary_components : dipakai
  payroll_periods ||--o{ payrolls : memuat
  employees ||--o{ payrolls : digaji
  payrolls ||--|{ payroll_items : rincian
  payrolls ||--o{ payslip_deliveries : dikirim
  suppliers |o--o{ stock_movements : memasok
  products ||--o{ stock_movements : bergerak
  customers ||--o{ invoices : ditagih
  invoices ||--|{ invoice_items : berisi
  products ||--o{ invoice_items : dijual
  invoices ||--o{ payments : dibayar
  document_categories ||--o{ documents : mengelompokkan
  users ||--o{ documents : mengunggah
  users ||--o{ stock_movements : menginput
  users ||--o{ activity_logs : melakukan
```

Tabel `tax_ter_rates`, `tax_brackets`, `ptkp_rates`, dan `bpjs_rates` berdiri sendiri sebagai referensi. Tabel `documents` bersifat polimorfik lewat `documentable_type` dan `documentable_id`.

## Kolom utama

Semua tabel punya `id` dan `timestamps`.

| Tabel | Kolom |
| --- | --- |
| users | name, email, password, role |
| departments | name |
| positions | name |
| employees | user_id, department_id, position_id, nik, npwp, ptkp_status, bank_account, base_salary, join_date |
| attendances | employee_id, date, check_in, check_out, status |
| leave_requests | employee_id, start_date, end_date, type, status |
| overtimes | employee_id, date, hours, status |
| salary_components | name, type, is_taxable |
| employee_salary_components | employee_id, salary_component_id, amount |
| payroll_periods | month, year, status |
| payrolls | payroll_period_id, employee_id, gross, pph21, total_deduction, net_pay, status |
| payroll_items | payroll_id, name, type, amount |
| payslip_deliveries | payroll_id, email, status, sent_at, error |
| suppliers | name, phone |
| products | sku, name, unit, price, min_stock |
| stock_movements | product_id, supplier_id (nullable), user_id, type, qty, source_type, source_id, moved_at |
| customers | name, email, address, npwp |
| invoices | customer_id, number, issue_date, due_date, subtotal, tax, total, status |
| invoice_items | invoice_id, product_id, qty, price, line_total |
| payments | invoice_id, amount, method, paid_at |
| document_categories | name, retention_years |
| documents | document_category_id, uploaded_by, title, file_path, version, documentable_type, documentable_id |
| tax_ter_rates | category, min_income, max_income, rate, effective_from |
| tax_brackets | min_income, max_income, rate, effective_from |
| ptkp_rates | status, amount, effective_from |
| bpjs_rates | program, company_rate, employee_rate, wage_cap, effective_from |
| activity_logs | user_id, action, subject_type, subject_id |
