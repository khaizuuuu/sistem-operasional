# 02 — Entity Relationship Diagram (ERD) & Kamus Data

Aplikasi menggunakan **27 tabel domain** utama yang dimigrasikan pada folder `database/migrations/` ditambah tabel infrastruktur bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`).

---

## 1. Entity Relationship Diagram (27 Tabel Domain)

```mermaid
erDiagram
  users ||--o| employees : "1-to-0..1 memiliki profil"
  users ||--o{ stock_movements : "mencatat mutasi"
  users ||--o{ documents : "mengunggah"
  users ||--o{ activity_logs : "melakukan aksi"

  departments ||--o{ employees : "memiliki"
  positions ||--o{ employees : "menjabat"

  employees ||--o{ attendances : "absensi"
  employees ||--o{ leave_requests : "pengajuan cuti"
  employees ||--o{ overtimes : "pengajuan lembur"
  employees ||--o{ employee_salary_components : "memiliki tunjangan/potongan"
  salary_components ||--o{ employee_salary_components : "dirujuk"

  payroll_periods ||--o{ payrolls : "memuat"
  employees ||--o{ payrolls : "menerima gaji"
  payrolls ||--|{ payroll_items : "rincian komponen"
  payrolls ||--o{ payslip_deliveries : "riwayat kirim email"

  suppliers |o--o{ stock_movements : "memasok barang"
  products ||--o{ stock_movements : "pergerakan stok"
  products ||--o{ invoice_items : "dijual pada"

  customers ||--o{ invoices : "ditagih"
  invoices ||--|{ invoice_items : "berisi item"
  invoices ||--o{ payments : "dibayar"

  document_categories ||--o{ documents : "mengelompokkan"

  tax_ter_rates {
    bigint id PK
    string category
    decimal min_income
    decimal max_income
    decimal rate
    date effective_from
  }
  tax_brackets {
    bigint id PK
    decimal min_income
    decimal max_income
    decimal rate
    date effective_from
  }
  ptkp_rates {
    bigint id PK
    string status
    string ter_category
    decimal amount
    date effective_from
  }
  bpjs_rates {
    bigint id PK
    string program
    decimal company_rate
    decimal employee_rate
    decimal wage_cap
    date effective_from
  }
```

### Relasi Polimorfik Lintas Domain
Tiga tabel menggunakan relasi polimorfik Laravel (`*_type`, `*_id`):
1. **`documents` (`documentable_type`, `documentable_id`):** mengaitkan berkas ke `App\Models\Payroll` (PDF slip gaji otomatis), `App\Models\Invoice` (PDF invoice otomatis), `App\Models\Employee`, atau `App\Models\Document` (versi turunan dokumen manual).
2. **`stock_movements` (`source_type`, `source_id`):** mengaitkan mutasi stok ke sumber otomatis seperti `App\Models\Invoice` saat pengiriman (`out`) atau pembatalan (`in`).
3. **`activity_logs` (`subject_type`, `subject_id`):** menyimpan referensi entitas apa pun yang menjadi target aktivitas audit.

---

## 2. Kamus Data Lengkap per Domain

Seluruh tabel domain memiliki primary key `id` (`BIGINT UNSIGNED AUTO_INCREMENT`) dan `created_at` / `updated_at` (`TIMESTAMP`).

### A. Domain Autentikasi, Pengguna & Audit Log

| Tabel | Kolom & Tipe Data | Constraint, Index & Keterangan |
| --- | --- | --- |
| **`users`** | `id`, `name` (`VARCHAR`), `email` (`VARCHAR`), `email_verified_at` (`TIMESTAMP nullable`), `password` (`VARCHAR` bcrypt), `role` (`VARCHAR(30)`), `remember_token` | `UNIQUE(email)`, `INDEX(role)`. Default `role = 'karyawan'`. |
| **`activity_logs`** | `id`, `user_id` (`FK -> users.id nullable`), `action` (`VARCHAR(100)`), `subject_type` (`VARCHAR nullable`), `subject_id` (`BIGINT UNSIGNED nullable`), `description` (`VARCHAR nullable`), `properties` (`JSON nullable`), `ip_address` (`VARCHAR(45) nullable`) | `ON DELETE SET NULL` pada `user_id`; `INDEX(action)`; `INDEX(subject_type, subject_id)`. |

*Tabel infrastruktur Laravel tambahan:* `password_reset_tokens` (`email` PK), `sessions` (`id` PK, `user_id` indexed, `ip_address(45)`, `user_agent`, `payload`, `last_activity` indexed), `cache` / `cache_locks`, dan `jobs` / `job_batches` / `failed_jobs`.

---

### B. Domain HRIS (`2026_01_01_000001_create_hris_tables.php`)

| Tabel | Kolom & Tipe Data | Constraint, Index & Keterangan |
| --- | --- | --- |
| **`departments`** | `id`, `name` (`VARCHAR`) | `UNIQUE(name)` |
| **`positions`** | `id`, `name` (`VARCHAR`) | `UNIQUE(name)` |
| **`employees`** | `id`, `user_id` (`FK nullable -> users.id`), `department_id` (`FK -> departments.id`), `position_id` (`FK -> positions.id`), `nik` (`TEXT`), `npwp` (`TEXT nullable`), `ptkp_status` (`VARCHAR(10)`), `bank_account` (`TEXT nullable`), `base_salary` (`DECIMAL(15,2)`), `join_date` (`DATE`) | `UNIQUE(user_id)` dengan `nullOnDelete()`; `restrictOnDelete()` untuk `department_id` dan `position_id`; `nik`, `npwp`, `bank_account` memakai cast **`encrypted`**. |
| **`attendances`** | `id`, `employee_id` (`FK -> employees.id`), `date` (`DATE`), `check_in` (`TIME nullable`), `check_out` (`TIME nullable`), `status` (`VARCHAR(30)`) | `UNIQUE(employee_id, date)`; `cascadeOnDelete()` pada `employee_id`. |
| **`leave_requests`** | `id`, `employee_id` (`FK -> employees.id`), `start_date` (`DATE`), `end_date` (`DATE`), `type` (`VARCHAR(30)`), `status` (`VARCHAR(30)` default `'pending'`) | `cascadeOnDelete()` pada `employee_id`. |
| **`overtimes`** | `id`, `employee_id` (`FK -> employees.id`), `date` (`DATE`), `hours` (`DECIMAL(5,2)`), `status` (`VARCHAR(30)` default `'pending'`) | `cascadeOnDelete()` pada `employee_id`. |

---

### C. Domain Payroll & Referensi Tarif Pajak/BPJS (`2026_01_01_000002` & `2026_01_01_000005`)

| Tabel | Kolom & Tipe Data | Constraint, Index & Keterangan |
| --- | --- | --- |
| **`salary_components`** | `id`, `name` (`VARCHAR`), `type` (`VARCHAR(20)`), `is_taxable` (`BOOLEAN` default `true`) | `UNIQUE(name)`. `type`: `'earning'` / `'deduction'`. |
| **`employee_salary_components`** | `id`, `employee_id` (`FK -> employees.id`), `salary_component_id` (`FK -> salary_components.id`), `amount` (`DECIMAL(15,2)`) | `UNIQUE(employee_id, salary_component_id)` (`emp_salary_comp_unique`); `cascadeOnDelete()` ke `employees`, `restrictOnDelete()` ke `salary_components`. |
| **`payroll_periods`** | `id`, `month` (`TINYINT UNSIGNED`), `year` (`SMALLINT UNSIGNED`), `status` (`VARCHAR(30)` default `'draft'`) | `UNIQUE(month, year)`. Status: `draft`, `disetujui`, `dibayar`. |
| **`payrolls`** | `id`, `payroll_period_id` (`FK -> payroll_periods.id`), `employee_id` (`FK -> employees.id`), `gross` (`DECIMAL(15,2)`), `pph21` (`DECIMAL(15,2)`), `total_deduction` (`DECIMAL(15,2)`), `net_pay` (`DECIMAL(15,2)`), `status` (`VARCHAR(30)` default `'draft'`) | `UNIQUE(payroll_period_id, employee_id)`; `cascadeOnDelete()` pada `payroll_period_id`, `restrictOnDelete()` pada `employee_id`. |
| **`payroll_items`** | `id`, `payroll_id` (`FK -> payrolls.id`), `name` (`VARCHAR`), `type` (`VARCHAR(20)`), `amount` (`DECIMAL(15,2)`) | `cascadeOnDelete()` pada `payroll_id`. `type`: `earning`, `deduction`, `benefit`, `tax_base`. |
| **`payslip_deliveries`** | `id`, `payroll_id` (`FK -> payrolls.id`), `email` (`VARCHAR`), `status` (`VARCHAR(30)`), `sent_at` (`TIMESTAMP nullable`), `error` (`TEXT nullable`) | `cascadeOnDelete()` pada `payroll_id`. Status: `queued`, `sent`, `failed`. |
| **`tax_ter_rates`** | `id`, `category` (`VARCHAR(5)`), `min_income` (`DECIMAL(15,2)`), `max_income` (`DECIMAL(15,2) nullable`), `rate` (`DECIMAL(7,4)`), `effective_from` (`DATE`) | `INDEX(category, effective_from)`. Kategori TER PP 58/2023 (`A`, `B`, `C`). |
| **`tax_brackets`** | `id`, `min_income` (`DECIMAL(15,2)`), `max_income` (`DECIMAL(15,2) nullable`), `rate` (`DECIMAL(7,4)`), `effective_from` (`DATE`) | `INDEX(effective_from)`. Lapisan progresif Pasal 17 UU HPP (5%–35%). |
| **`ptkp_rates`** | `id`, `status` (`VARCHAR(10)`), `ter_category` (`VARCHAR(5) nullable`), `amount` (`DECIMAL(15,2)`), `effective_from` (`DATE`) | `INDEX(status, effective_from)`. Status `TK/0`–`K/3` & kategori TER. |
| **`bpjs_rates`** | `id`, `program` (`VARCHAR(50)`), `company_rate` (`DECIMAL(7,4)`), `employee_rate` (`DECIMAL(7,4)`), `wage_cap` (`DECIMAL(15,2) nullable`), `effective_from` (`DATE`) | `INDEX(program, effective_from)`. Program: `Kesehatan`, `JHT`, `JKK`, `JKM`, `JP`. |

---

### D. Domain Operasional — Stok & Invoice (`2026_01_01_000003_create_inventory_and_invoice_tables.php`)

| Tabel | Kolom & Tipe Data | Constraint, Index & Keterangan |
| --- | --- | --- |
| **`suppliers`** | `id`, `name` (`VARCHAR`), `phone` (`VARCHAR(50) nullable`) | Master pemasok barang. |
| **`products`** | `id`, `sku` (`VARCHAR(64)`), `name` (`VARCHAR`), `unit` (`VARCHAR(30)`), `price` (`DECIMAL(15,2)`), `min_stock` (`INTEGER` default `0`) | `UNIQUE(sku)`. Stok terkini dihitung dinamis dari `stock_movements` (`scopeWithCurrentStock`). |
| **`stock_movements`** | `id`, `product_id` (`FK -> products.id`), `supplier_id` (`FK nullable -> suppliers.id`), `user_id` (`FK -> users.id`), `type` (`VARCHAR(20)`), `qty` (`INTEGER`), `source_type` (`VARCHAR nullable`), `source_id` (`BIGINT UNSIGNED nullable`), `moved_at` (`TIMESTAMP`) | `restrictOnDelete()` pada `product_id` & `user_id`; `nullOnDelete()` pada `supplier_id`; `INDEX(source_type, source_id)`. |
| **`customers`** | `id`, `name` (`VARCHAR`), `email` (`VARCHAR nullable`), `address` (`TEXT nullable`), `npwp` (`TEXT nullable`) | `npwp` memakai cast **`encrypted`**. |
| **`invoices`** | `id`, `customer_id` (`FK -> customers.id`), `number` (`VARCHAR(50)`), `issue_date` (`DATE`), `due_date` (`DATE`), `subtotal` (`DECIMAL(15,2)`), `tax` (`DECIMAL(15,2)`), `total` (`DECIMAL(15,2)`), `status` (`VARCHAR(30)` default `'draft'`) | `UNIQUE(number)` format `INV/YYYYMM/XXXX`; `restrictOnDelete()` pada `customer_id`. |
| **`invoice_items`** | `id`, `invoice_id` (`FK -> invoices.id`), `product_id` (`FK -> products.id`), `qty` (`INTEGER`), `price` (`DECIMAL(15,2)`), `line_total` (`DECIMAL(15,2)`) | `cascadeOnDelete()` pada `invoice_id`; `restrictOnDelete()` pada `product_id`. |
| **`payments`** | `id`, `invoice_id` (`FK -> invoices.id`), `amount` (`DECIMAL(15,2)`), `method` (`VARCHAR(50)`), `paid_at` (`TIMESTAMP`) | `cascadeOnDelete()` pada `invoice_id`. |

---

### E. Domain Arsip Dokumen (`2026_01_01_000004_create_document_tables.php`)

| Tabel | Kolom & Tipe Data | Constraint, Index & Keterangan |
| --- | --- | --- |
| **`document_categories`** | `id`, `name` (`VARCHAR`), `retention_years` (`SMALLINT UNSIGNED` default `5`) | `UNIQUE(name)`. Default seed: `Slip Gaji` (5 thn), `Invoice` (10 thn), `Kontrak Karyawan` (10 thn), `Dokumen Operasional` (5 thn). |
| **`documents`** | `id`, `document_category_id` (`FK -> document_categories.id`), `uploaded_by` (`FK -> users.id`), `title` (`VARCHAR`), `file_path` (`VARCHAR`), `version` (`INT UNSIGNED` default `1`), `documentable_type` (`VARCHAR nullable`), `documentable_id` (`BIGINT UNSIGNED nullable`) | `restrictOnDelete()` pada kategori & pengunggah; `INDEX(documentable_type, documentable_id)`; berkas disimpan di `storage/app/private`. |
