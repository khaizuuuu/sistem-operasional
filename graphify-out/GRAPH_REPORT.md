# Graph Report - project1  (2026-12-25)

## Corpus Check
- Corpus is ~38,265 words - fits in a single context window. You may not need a graph.

## Summary
- 1053 nodes · 2272 edges · 83 communities (38 shown, 45 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 196 edges (avg confidence: 0.93)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Payroll Calculation & Payslip Mail
- Database Schema Migrations
- Inventory & Invoice Transactions
- Archive Documents & PDF Export
- Bootstrap 5 UI & Shell
- Eloquent Domain Model Relations
- Livewire Page Controllers
- Master Data Role Policies
- RBAC Roles & Matrix
- HRIS & Payroll Record Policies
- Phase 2 Models & Relations
- Employee HasMany Relationships
- Web Routes & Auth Session
- User Model & Access Policy
- Attendance Tracking & Shift UI
- Master Resource & Rate Models
- Core Feature Integration Tests
- Payroll Period Workflow & Logs
- Leave & Overtime Policies
- Framework Config & UserFactory
- Generic Master CRUD Component
- Payroll & Period Locking Policies
- Employee Data & Masking UI
- Invoice Creation & Payments UI
- Paginated Audit & Overtime Logs
- Authentication & Demo Login Seeder
- Leave Requests & HRIS Seeder
- Super Admin User Management
- Overtime Approval Livewire Logic
- Payroll Blade View Bindings
- Documentation, Storage & Queue Config
- Authentication & Demo Account Tests
- Invoice Blade View Bindings
- Inventory Stock UI & Docs
- Stock Movement & Polymorphic Links
- Composer Package Metadata
- Composer Automation Scripts
- Shared HRIS Approval Concern
- PRD Specification & ERD Domains
- Stock Livewire Route Closures
- Activity Audit Log & Policy
- Product Catalog & Stock Scope
- Employee Policy & NIK Privacy
- Laravel Bootstrap & Public Entry
- Attendance Blade View Bindings
- Composer Dependency Config
- Composer Runtime Dependencies & Stack
- Composer Development Dependencies
- Schema & Master Test Suite
- User & RBAC Test Suite
- Document Visibility Policy
- Invoice Transition & Delete Policy
- Employee Blade View Bindings
- Attendance Role Policy
- Composer PSR-4 App Autoload
- Archive Blade View Bindings
- Leave Request Blade View
- Overtime Blade View Bindings
- Master Data Blade View
- User Management Blade View
- Stock & Invoice Test Suite
- BPJS Rate Policy
- Document Category Policy
- Payroll Item Policy
- Supplier Policy
- Tax Bracket Policy
- Tax TER Rate Policy
- Composer Test Autoload
- Composer Laravel Extra Config
- Stock Index Blade View

## God Nodes (most connected - your core abstractions)
1. `User` - 113 edges
2. `UserRole` - 64 edges
3. `RolePolicy` - 36 edges
4. `Invoice` - 33 edges
5. `ActivityLog` - 31 edges
6. `Document` - 31 edges
7. `Employee` - 30 edges
8. `Payroll` - 28 edges
9. `InvoiceService` - 26 edges
10. `InvoiceIndex` - 24 edges

## Surprising Connections (you probably didn't know these)
- `Akun Uji Default 5 Role (UserSeeder)` --references--> `UserRole`  [INFERRED]
  README.md → app/Enums/UserRole.php
- `Fase 1: Fondasi Laravel 13, Auth, RBAC 5 Role, Policy & Activity Log` --references--> `UserRole`  [INFERRED]
  README.md → app/Enums/UserRole.php
- `Matriks Hak Akses per Role (5 Role x 8 Kelompok Fitur)` --references--> `SuperAdmin`  [INFERRED]
  PANDUAN-PENGGUNAAN.md → app/Enums/UserRole.php
- `Matriks Hak Akses per Role (5 Role x 8 Kelompok Fitur)` --references--> `HrPayroll`  [INFERRED]
  PANDUAN-PENGGUNAAN.md → app/Enums/UserRole.php
- `Matriks Hak Akses per Role (5 Role x 8 Kelompok Fitur)` --references--> `Gudang`  [INFERRED]
  PANDUAN-PENGGUNAAN.md → app/Enums/UserRole.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Alur Payroll, Penguncian, Arsip Slip PDF & Pengiriman Email Queue** — panduan_penggunaan_alur_payroll_bulanan, panduan_penggunaan_pengiriman_slip_gaji, prd_erd_sistem_operasional_rule_payroll_terkunci, prd_erd_sistem_operasional_rule_arsip_otomatis_pdf, app_livewire_payroll_payrollindex_payrollindex, app_services_payrollcalculator_payrollcalculator, app_services_payslipservice_payslipservice, app_jobs_sendpayslipjob_sendpayslipjob, app_mail_payslipmail_payslipmail, app_http_controllers_documentcontroller_documentcontroller_payslip, app_models_document_document [INFERRED 0.95]
- **Alur Invoice Terkirim/Batal, Mutasi Stok Otomatis & Arsip PDF** — panduan_penggunaan_siklus_invoice_piutang, panduan_penggunaan_manajemen_stok, prd_erd_sistem_operasional_rule_invoice_stok, prd_erd_sistem_operasional_rule_arsip_otomatis_pdf, app_livewire_invoices_invoiceindex_invoiceindex, app_livewire_inventory_stockindex_stockindex, app_services_invoiceservice_invoiceservice, app_services_inventoryservice_inventoryservice, app_http_controllers_documentcontroller_documentcontroller_invoice, app_models_document_document [INFERRED 0.95]
- **Arsitektur Auth Demo Login, RBAC 5 Role & Shell UI Bootstrap 5.3 Collapsible Sidebar** — readme_akun_demo_non_produksi, readme_migrasi_bootstrap_5_3_icons_vite, readme_navigasi_sidebar_dropdown_toggleable, panduan_penggunaan_sidebar_toggle_shell, app_livewire_auth_login_login, database_seeders_userseeder_userseeder, app_enums_userrole_userrole, app_providers_appserviceprovider_appserviceprovider, resources_views_layouts_app_blade, resources_js_app [INFERRED 0.95]

## Communities (83 total, 45 thin omitted)

### Community 0 - "Payroll Calculation & Payslip Mail"
Cohesion: 0.05
Nodes (18): {closure#1}(), SendPayslipJob, {closure#1}(), PayslipMail, Payroll, PayrollPeriod, PayslipDelivery, {closure#1}() (+10 more)

### Community 1 - "Database Schema Migrations"
Cohesion: 0.05
Nodes (38): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+30 more)

### Community 2 - "Inventory & Invoice Transactions"
Cohesion: 0.06
Nodes (14): Invoice, Payment, {closure#1}(), InventoryService, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+6 more)

### Community 3 - "Archive Documents & PDF Export"
Cohesion: 0.06
Nodes (21): {closure#2}(), DocumentController, ArchiveIndex, {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#11}() (+13 more)

### Community 4 - "Bootstrap 5 UI & Shell"
Cohesion: 0.07
Nodes (25): AppServiceProvider, devDependencies, axios@^1.11.0, bootstrap@^5.3.9, bootstrap-icons@^1.13.2, concurrently@^9.0.1, laravel-vite-plugin@^2.0.0, vite@^7.0.7 (+17 more)

### Community 5 - "Eloquent Domain Model Relations"
Cohesion: 0.09
Nodes (5): EmployeeSalaryComponent, InvoiceItem, LeaveRequest, Overtime, PayrollItem

### Community 6 - "Livewire Page Controllers"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#2}(), DashboardIndex

### Community 7 - "Master Data Role Policies"
Cohesion: 0.07
Nodes (7): CustomerPolicy, DepartmentPolicy, PositionPolicy, ProductPolicy, PtkpRatePolicy, RolePolicy, SalaryComponentPolicy

### Community 8 - "RBAC Roles & Matrix"
Cohesion: 0.10
Nodes (11): UserRole, Gudang, HrPayroll, Karyawan, Keuangan, SuperAdmin, EmployeeSalaryComponentPolicy, InvoiceItemPolicy (+3 more)

### Community 10 - "Phase 2 Models & Relations"
Cohesion: 0.11
Nodes (7): Customer, DocumentCategory, SalaryComponent, Supplier, MasterDataSeeder, Master Data (7 Tabel) & Referensi Tarif Pajak/BPJS (4 Tabel) via /master/{resource}, Fase 2: Migrasi 27 Tabel ERD, Enkripsi Sensitif & CRUD MasterResource

### Community 12 - "Web Routes & Auth Session"
Cohesion: 0.12
Nodes (6): AuthenticatedSessionController, Controller, EditProfile, Profil Saya (/profile) & Keluar Sesi (POST /logout), public/robots.txt — Kebijakan Crawler Aplikasi, Allow-All Robots Directive (User-agent: *, Disallow: kosong)

### Community 13 - "User Model & Access Policy"
Cohesion: 0.19
Nodes (3): User, UserPolicy, Menu Dropdown Collapsible Sidebar Berbasis Izin Role

### Community 14 - "Attendance Tracking & Shift UI"
Cohesion: 0.15
Nodes (3): AttendanceIndex, Attendance, HRIS Absensi Mandiri Check-In/Out & Input Admin/HR (/hris/attendances)

### Community 15 - "Master Resource & Rate Models"
Cohesion: 0.12
Nodes (6): BpjsRate, PtkpRate, TaxBracket, TaxTerRate, {closure#6}(), {closure#7}()

### Community 16 - "Core Feature Integration Tests"
Cohesion: 0.17
Nodes (4): ExampleTest, InfrastructureConfigTest, Phase3HrisTest, TestCase

### Community 25 - "Authentication & Demo Login Seeder"
Cohesion: 0.36
Nodes (5): Login, UserSeeder, loginDemo, Login (/login), Rate Limit 5x Percobaan & Panel Akun Demo, Akun Demo Non-Produksi (/login)

### Community 26 - "Leave Requests & HRIS Seeder"
Cohesion: 0.17
Nodes (4): LeaveRequestIndex, HrisSeeder, HRIS Pengajuan & Persetujuan Cuti (/hris/leave-requests) & Lembur (/hris/overtimes), Fase 3: Modul HRIS Lengkap & Isolasi Data Karyawan

### Community 29 - "Payroll Blade View Bindings"
Cohesion: 0.18
Nodes (10): approvePeriod, calculatePeriod, markPaidPeriod, openComponentModal, openPeriodModal, removeEmployeeComponent, closeModals, openDetail (+2 more)

### Community 30 - "Documentation, Storage & Queue Config"
Cohesion: 0.22
Nodes (6): PANDUAN-PENGGUNAAN.md — Panduan Penggunaan Aplikasi, Dashboard Adaptif Per-Role (/dashboard), Persiapan Database, Storage Private, Queue Database & Mail Log, README.md — Sistem Operasional dan Administrasi Perusahaan, Akun Uji Default 5 Role (UserSeeder), Fase 1: Fondasi Laravel 13, Auth, RBAC 5 Role, Policy & Activity Log

### Community 32 - "Invoice Blade View Bindings"
Cohesion: 0.20
Nodes (9): addItem, cancelInvoice, deleteDraft, removeItem, closeModals, openCreate, openDetail, openEdit (+1 more)

### Community 34 - "Inventory Stock UI & Docs"
Cohesion: 0.22
Nodes (3): StockIndex, Manajemen Stok Produk & Mutasi In/Out/Adjustment (/inventory/stocks), PRD 7 Fitur Utama (HRIS, Payroll, Slip Gaji, Arsip, Stok, Invoice, Dashboard)

### Community 36 - "Composer Package Metadata"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 37 - "Composer Automation Scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 39 - "PRD Specification & ERD Domains"
Cohesion: 0.39
Nodes (6): Department, prd-erd-sistem-operasional.md — PRD & ERD Sistem Operasional dan Administrasi, ERD Domain Arsip Polimorfik & Audit (document_categories, documents, activity_logs), ERD Domain HRIS (users, departments, positions, employees, attendances, leave_requests, overtimes), ERD Domain Payroll & Tarif (salary_components, employee_salary_components, payroll_periods, payrolls, payroll_items, payslip_deliveries, tax_ter_rates, tax_brackets, ptkp_rates, bpjs_rates), ERD Domain Operasional (suppliers, products, stock_movements, customers, invoices, invoice_items, payments)

### Community 42 - "Activity Audit Log & Policy"
Cohesion: 0.38
Nodes (3): ActivityLog, ActivityLogPolicy, Administrasi Pengguna (/users) & Activity Log Khusus Super Admin (/activity-logs)

### Community 46 - "Attendance Blade View Bindings"
Cohesion: 0.29
Nodes (6): checkIn, checkOut, closeModal, delete, openCreate, openEdit

### Community 47 - "Composer Dependency Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 48 - "Composer Runtime Dependencies & Stack"
Cohesion: 0.38
Nodes (7): require, barryvdh/laravel-dompdf, laravel/framework, laravel/tinker, livewire/livewire, php, PRD Stack Awal (Laravel 13, PHP 8.3+, MySQL 8, Blade, Livewire, Tailwind CSS, Queue DB)

### Community 49 - "Composer Development Dependencies"
Cohesion: 0.29
Nodes (7): require-dev, fakerphp/faker, laravel/pail, laravel/pint, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 54 - "Employee Blade View Bindings"
Cohesion: 0.33
Nodes (5): closeModal, delete, openCreate, openDetail, openEdit

### Community 56 - "Composer PSR-4 App Autoload"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 58 - "Archive Blade View Bindings"
Cohesion: 0.40
Nodes (4): openNewVersion, openUpload, closeModal, delete

### Community 59 - "Leave Request Blade View"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, setStatus

### Community 60 - "Overtime Blade View Bindings"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, setStatus

### Community 61 - "Master Data Blade View"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, openEdit

### Community 62 - "User Management Blade View"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, openEdit

### Community 72 - "Composer Test Autoload"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 73 - "Composer Laravel Extra Config"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

## Knowledge Gaps
- **54 isolated node(s):** `openUpload`, `openNewVersion`, `delete`, `closeModal`, `loginDemo` (+49 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 386 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **45 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User Model & Access Policy` to `Payroll Calculation & Payslip Mail`, `Inventory & Invoice Transactions`, `Archive Documents & PDF Export`, `Livewire Page Controllers`, `Master Data Role Policies`, `RBAC Roles & Matrix`, `HRIS & Payroll Record Policies`, `Phase 2 Models & Relations`, `Employee HasMany Relationships`, `Web Routes & Auth Session`, `Core Feature Integration Tests`, `Payroll Period Workflow & Logs`, `Leave & Overtime Policies`, `Framework Config & UserFactory`, `Payroll & Period Locking Policies`, `Paginated Audit & Overtime Logs`, `Leave Requests & HRIS Seeder`, `Overtime Approval Livewire Logic`, `Documentation, Storage & Queue Config`, `Authentication & Demo Account Tests`, `Employee File Closure Handlers`, `Shared HRIS Approval Concern`, `PRD Specification & ERD Domains`, `Attendance Livewire Route Closures`, `Activity Audit Log & Policy`, `Employee Policy & NIK Privacy`, `User & RBAC Test Suite`, `Document Visibility Policy`, `Invoice Transition & Delete Policy`, `Attendance Role Policy`, `Payroll Item Policy`?**
  _High betweenness centrality (0.172) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `User` (e.g. with `ERD Domain HRIS (users, departments, positions, employees, attendances, leave_requests, overtimes)` and `Fase 1: Fondasi Laravel 13, Auth, RBAC 5 Role, Policy & Activity Log`) actually correct?**
  _`User` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `openUpload`, `openNewVersion`, `delete` to the rest of the system?**
  _54 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Payroll Calculation & Payslip Mail` be split into smaller, more focused modules?**
  _Cohesion score 0.05365296803652968 - nodes in this community are weakly interconnected._
- **Why does `UserRole` connect `RBAC Roles & Matrix` to `Payroll Calculation & Payslip Mail`, `Database Schema Migrations`, `Inventory & Invoice Transactions`, `Archive Documents & PDF Export`, `Bootstrap 5 UI & Shell`, `Livewire Page Controllers`, `Master Data Role Policies`, `HRIS & Payroll Record Policies`, `Phase 2 Models & Relations`, `User Model & Access Policy`, `Core Feature Integration Tests`, `Leave & Overtime Policies`, `Framework Config & UserFactory`, `Payroll & Period Locking Policies`, `Super Admin User Management`, `Documentation, Storage & Queue Config`, `Authentication & Demo Account Tests`, `Employee Policy & NIK Privacy`, `User & RBAC Test Suite`, `Document Visibility Policy`, `Invoice Transition & Delete Policy`, `Attendance Role Policy`, `BPJS Rate Policy`, `Document Category Policy`, `Payroll Item Policy`, `Supplier Policy`, `Tax Bracket Policy`, `Tax TER Rate Policy`?**
  _High betweenness centrality (0.165) - this node is a cross-community bridge._
- **Are the 4 inferred relationships involving `UserRole` (e.g. with `Matriks Hak Akses per Role (5 Role x 8 Kelompok Fitur)` and `PRD 5 Role Pengguna (Super Admin, HR/Payroll, Gudang, Keuangan, Karyawan)`) actually correct?**
  _`UserRole` has 4 INFERRED edges - model-reasoned connections that need verification._
- **Should `Database Schema Migrations` be split into smaller, more focused modules?**
  _Cohesion score 0.05070422535211268 - nodes in this community are weakly interconnected._