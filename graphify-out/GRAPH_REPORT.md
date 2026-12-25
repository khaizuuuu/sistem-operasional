# Graph Report - project1  (2026-12-25)

## Corpus Check
- 8 files · ~46,012 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1140 nodes · 2936 edges · 66 communities (42 shown, 24 thin omitted)
- Extraction: 82% EXTRACTED · 18% INFERRED · 0% AMBIGUOUS · INFERRED: 535 edges (avg confidence: 0.94)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Database Schema Migrations
- Archive Documents & PDF Export
- RBAC Role Policies Registry
- HRIS Components & Audit Trail
- Bootstrap 5 Stack & App Shell
- Web Routes, Auth & Profile
- HRIS & Record Ownership Policies
- Composer Config & UserFactory
- Feature Test Suite & Quality
- Employee & Master Domain Models
- User Model & Access Policy
- Organization Seeders & Config Tests
- Model BelongsTo Relationships
- Generic Master CRUD & Seeders
- Payroll Index & Payslip Queue
- Payroll Tax & BPJS Reference Models
- Payslip Service & Payroll FR-04
- Dashboard KPIs & Product Stock
- Invoice UI Component Actions
- Invoice Model & PDF Streaming
- Payroll Calculator & Period Logic
- Payments & Inventory Service Logic
- Super Admin User Management UI
- Payroll Period Workflow Actions
- RBAC Personas & Access Matrix
- Payroll Locking & State Policies
- Stock Inventory UI Component
- Payroll Model & Delivery Links
- Payslip Mail Template & Delivery
- Customer Encryption & Schema Tests
- Payroll Blade View Bindings
- Invoice Blade View Bindings
- Activity Log Pagination & Policy
- Audit Logging & Master Resource
- Invoice/Stock Seeder & Atomicity
- System Design Docs Index
- Leave & Overtime Models
- PRD Specification & ERD Baseline
- ERD Domains & Data Dictionary
- Stock & Invoice Workflows FR-05
- Attendance Blade View Bindings
- Official Tax & BPJS Seeder
- DFD Level 0 & Level 1 Processes
- Invoice Transition & Guard Policy
- Append-Only Stock Movement Policy
- Employee Blade View Bindings
- Archive Blade View Bindings
- Leave Request Blade View
- Overtime Blade View Bindings
- Master Data Blade View
- User Management Blade View
- Stock & Invoice Feature Tests
- Stock Index Blade View

## God Nodes (most connected - your core abstractions)
1. `User` - 117 edges
2. `UserRole` - 68 edges
3. `Invoice` - 40 edges
4. `ActivityLog` - 40 edges
5. `RolePolicy` - 38 edges
6. `Employee` - 36 edges
7. `Document` - 36 edges
8. `Payroll` - 33 edges
9. `InvoiceService` - 31 edges
10. `InvoiceIndex` - 30 edges

## Surprising Connections (you probably didn't know these)
- `Pemetaan 5 Aktor UserRole (Super Admin, HR/Payroll, Gudang, Keuangan, Karyawan) & Aktor Sekunder Queue Worker` --references--> `SendPayslipJob`  [INFERRED]
  docs/04-USE-CASE-DIAGRAM.md → app/Jobs/SendPayslipJob.php
- `FR-04: Modul Payroll TER/Pasal 17/BPJS, Penguncian, Arsip PDF & Email Signed URL 168 Jam` --references--> `PayslipMail`  [INFERRED]
  docs/01-PRD.md → app/Mail/PayslipMail.php
- `Pengiriman Email Slip Gaji via Queue & Signed URL 168 Jam (/payslips/{payroll}/download)` --references--> `PayslipMail`  [INFERRED]
  PANDUAN-PENGGUNAAN.md → app/Mail/PayslipMail.php
- `FR-04: Modul Payroll TER/Pasal 17/BPJS, Penguncian, Arsip PDF & Email Signed URL 168 Jam` --references--> `Payroll`  [INFERRED]
  docs/01-PRD.md → app/Models/Payroll.php
- `ERD Domain C: Payroll & Referensi Tarif Pajak/BPJS (10 Tabel: salary_components s.d. bpjs_rates)` --references--> `Payroll`  [INFERRED]
  docs/02-ERD.md → app/Models/Payroll.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Alur Invoice Terkirim/Batal, Mutasi Stok Otomatis & Arsip PDF** — panduan_penggunaan_siklus_invoice_piutang, panduan_penggunaan_manajemen_stok, prd_erd_sistem_operasional_rule_invoice_stok, prd_erd_sistem_operasional_rule_arsip_otomatis_pdf, app_livewire_invoices_invoiceindex_invoiceindex, app_livewire_inventory_stockindex_stockindex, app_services_invoiceservice_invoiceservice, app_services_inventoryservice_inventoryservice, app_http_controllers_documentcontroller_documentcontroller_invoice, app_models_document_document [INFERRED 0.95]
- **Alur Payroll, Penguncian, Arsip Slip PDF & Pengiriman Email Queue** — panduan_penggunaan_alur_payroll_bulanan, panduan_penggunaan_pengiriman_slip_gaji, prd_erd_sistem_operasional_rule_payroll_terkunci, prd_erd_sistem_operasional_rule_arsip_otomatis_pdf, app_livewire_payroll_payrollindex_payrollindex, app_services_payrollcalculator_payrollcalculator, app_services_payslipservice_payslipservice, app_jobs_sendpayslipjob_sendpayslipjob, app_mail_payslipmail_payslipmail, app_http_controllers_documentcontroller_documentcontroller_payslip, app_models_document_document [INFERRED 0.95]
- **Arsitektur Auth Demo Login, RBAC 5 Role & Shell UI Bootstrap 5.3 Collapsible Sidebar** — readme_akun_demo_non_produksi, readme_migrasi_bootstrap_5_3_icons_vite, readme_navigasi_sidebar_dropdown_toggleable, panduan_penggunaan_sidebar_toggle_shell, app_livewire_auth_login_login, database_seeders_userseeder_userseeder, app_enums_userrole_userrole, app_providers_appserviceprovider_appserviceprovider, resources_views_layouts_app_blade, resources_js_app [INFERRED 0.95]
- **Spesifikasi PRD: 5 Persona RBAC (UserRole), Kebutuhan Fungsional FR-01..FR-08 & NFR-01..NFR-06** — docs_01_prd, docs_01_prd_rbac_5_persona, docs_01_prd_persona_super_admin, docs_01_prd_persona_hr_payroll, docs_01_prd_persona_gudang, docs_01_prd_persona_keuangan, docs_01_prd_persona_karyawan, docs_01_prd_matriks_policy_dan_immutability, docs_01_prd_fr_01_autentikasi_demo_profil_navigasi, docs_01_prd_fr_02_dashboard_adaptif, docs_01_prd_fr_03_modul_hris, docs_01_prd_fr_04_modul_payroll_dan_slip_gaji, docs_01_prd_fr_05_modul_stok_dan_invoice, docs_01_prd_fr_06_modul_arsip_dokumen, docs_01_prd_fr_07_master_data_referensi_tarif, docs_01_prd_fr_08_administrasi_pengguna_audit_log, docs_01_prd_nfr_01_enkripsi_data_sensitif, docs_01_prd_nfr_02_keamanan_berkas_privat, docs_01_prd_nfr_03_integritas_transaksional, docs_01_prd_nfr_04_auditabilitas_activity_log, docs_01_prd_nfr_05_performa_disiplin_orm, docs_01_prd_nfr_06_kualitas_pengujian_pint, app_enums_userrole_userrole, app_policies_rolepolicy_rolepolicy [EXTRACTED 1.00]
- **Skema ERD 27 Tabel Domain, Relasi Polimorfik (documents, stock_movements, activity_logs) & Enkripsi Sensitif** — docs_02_erd, docs_02_erd_domain_autentikasi_audit, docs_02_erd_domain_hris, docs_02_erd_domain_payroll_tarif, docs_02_erd_domain_operasional_stok_invoice, docs_02_erd_domain_arsip_dokumen, docs_02_erd_polimorfik_documents, docs_02_erd_polimorfik_stock_movements, docs_02_erd_polimorfik_activity_logs, docs_02_erd_aturan_enkripsi_sensitif, docs_02_erd_aturan_referential_integrity_dan_decimal, app_models_document_document, app_models_stockmovement_stockmovement, app_models_activitylog_activitylog, app_models_employee_employee, app_models_customer_customer, tests_feature_phase2schemaandmastertest_phase2schemaandmastertest [EXTRACTED 1.00]
- **Alur Data End-to-End DFD Level 0 & Level 1 (Proses 1.0–7.0, Store D1–D10 & Modul Eksekutor)** — docs_03_dfd_level_0_context_diagram, docs_03_dfd_proses_1_0_auth_rbac_user, docs_03_dfd_proses_2_0_hris, docs_03_dfd_proses_3_0_payroll_slip, docs_03_dfd_proses_4_0_stok_gudang, docs_03_dfd_proses_5_0_invoice_piutang, docs_03_dfd_proses_6_0_arsip_dokumen, docs_03_dfd_proses_7_0_dashboard_audit, docs_03_dfd_data_stores_d1_d10, app_livewire_auth_login_login, app_services_payrollcalculator_payrollcalculator, app_services_inventoryservice_inventoryservice, app_services_invoiceservice_invoiceservice, app_http_controllers_documentcontroller_documentcontroller, app_livewire_dashboard_dashboardindex_dashboardindex, app_models_activitylog_activitylog [EXTRACTED 1.00]
- **Orkestrasi Use Case (UC-01–UC-19) & 5 Swimlane Activity Diagram Lintas Aktor RBAC** — docs_04_use_case_diagram_aktor_rbac_dan_queue_worker, docs_04_use_case_diagram_uc01_login_demo_ratelimit, docs_04_use_case_diagram_uc03_uc07_hris, docs_04_use_case_diagram_uc08_uc12_payroll_slip, docs_04_use_case_diagram_uc13_mutasi_stok, docs_04_use_case_diagram_uc14_uc16_siklus_invoice, docs_04_use_case_diagram_uc17_arsip_retensi, docs_05_activity_diagram_swimlane_1_auth_ratelimit_demo, docs_05_activity_diagram_swimlane_2_hris_absensi_cuti_lembur, docs_05_activity_diagram_swimlane_3_payroll_ter_pasal17_queue, docs_05_activity_diagram_swimlane_4_stok_invoice_piutang, docs_05_activity_diagram_swimlane_5_arsip_versi_retensi, app_enums_userrole_userrole, app_livewire_hris_concerns_managesapprovalrequests_managesapprovalrequests, app_jobs_sendpayslipjob_sendpayslipjob, app_policies_documentpolicy_documentpolicy [INFERRED 0.95]
- **Arsitektur Berlapis Livewire, Bootstrap 5 Collapsible Sidebar, State Machines & Critical Sequences** — docs_06_arsitektur_dan_state_sequence_layered_architecture, docs_06_arsitektur_dan_state_sequence_bootstrap5_collapsible_sidebar, docs_06_arsitektur_dan_state_sequence_state_payroll, docs_06_arsitektur_dan_state_sequence_state_invoice, docs_06_arsitektur_dan_state_sequence_seq_payroll_payslip_signed_url, docs_06_arsitektur_dan_state_sequence_seq_invoice_stok_batal, docs_06_arsitektur_dan_state_sequence_enkripsi_storage_privat, docs_06_arsitektur_dan_state_sequence_concurrency_lock_for_update, routes_web, resources_views_layouts_app_blade, resources_js_app, app_providers_appserviceprovider_appserviceprovider, app_services_payrollcalculator_payrollcalculator, app_services_payslipservice_payslipservice, app_services_invoiceservice_invoiceservice, app_services_inventoryservice_inventoryservice, app_http_controllers_documentcontroller_documentcontroller, app_models_document_document [INFERRED 0.95]

## Communities (66 total, 24 thin omitted)

### Community 0 - "Database Schema Migrations"
Cohesion: 0.05
Nodes (38): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+30 more)

### Community 1 - "Archive Documents & PDF Export"
Cohesion: 0.06
Nodes (26): {closure#1}(), DocumentController, ArchiveIndex, {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#11}() (+18 more)

### Community 2 - "RBAC Role Policies Registry"
Cohesion: 0.04
Nodes (17): UserRole, BpjsRatePolicy, CustomerPolicy, DepartmentPolicy, DocumentCategoryPolicy, EmployeeSalaryComponentPolicy, InvoiceItemPolicy, PaymentPolicy (+9 more)

### Community 3 - "HRIS Components & Audit Trail"
Cohesion: 0.05
Nodes (13): AttendanceIndex, ManagesApprovalRequests, EmployeeIndex, LeaveRequestIndex, OvertimeIndex, Attendance, HrisSeeder, FR-03: Modul HRIS Karyawan, Absensi Mandiri, Cuti & Lembur (/hris/*) (+5 more)

### Community 4 - "Bootstrap 5 Stack & App Shell"
Cohesion: 0.05
Nodes (44): AppServiceProvider, require, barryvdh/laravel-dompdf, require-dev, fakerphp/faker, laravel/pail, mockery/mockery, nunomaduro/collision (+36 more)

### Community 5 - "Web Routes, Auth & Profile"
Cohesion: 0.07
Nodes (19): AuthenticatedSessionController, Controller, Login, EditProfile, {closure#1}(), {closure#2}(), FR-01: Autentikasi Rate-Limited (5x), Akun Demo Non-Produksi, Profil & Shell Sidebar, DFD 1.0 — Autentikasi, RBAC & Manajemen User (+11 more)

### Community 6 - "HRIS & Record Ownership Policies"
Cohesion: 0.08
Nodes (6): AttendancePolicy, EmployeePolicy, LeaveRequestPolicy, OvertimePolicy, PayrollItemPolicy, UC-03 s.d. UC-07: Modul HRIS (Pegawai Enkripsi, Absensi Mandiri/Manual, Ajuan & Keputusan Cuti/Lembur)

### Community 7 - "Composer Config & UserFactory"
Cohesion: 0.05
Nodes (36): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+28 more)

### Community 8 - "Feature Test Suite & Quality"
Cohesion: 0.06
Nodes (8): laravel/pint, Verifikasi Terotomasi: 9 Berkas Feature Test (39 passed, 360 assertions), AuthTest, ExampleTest, Phase3HrisTest, Phase4PayrollTest, Phase6ArchiveAndDashboardTest, UserManagementAndRbacTest

### Community 9 - "Employee & Master Domain Models"
Cohesion: 0.10
Nodes (4): DocumentCategory, Employee, SalaryComponent, Supplier

### Community 10 - "User Model & Access Policy"
Cohesion: 0.12
Nodes (4): User, UserPolicy, Pemetaan 5 Aktor UserRole (Super Admin, HR/Payroll, Gudang, Keuangan, Karyawan) & Aktor Sekunder Queue Worker, Menu Dropdown Collapsible Sidebar Berbasis Izin Role

### Community 11 - "Organization Seeders & Config Tests"
Cohesion: 0.14
Nodes (7): Department, Position, UserSeeder, Akun Uji Default 5 Role (UserSeeder), Fase 1: Fondasi Laravel 13, Auth, RBAC 5 Role, Policy & Activity Log, InfrastructureConfigTest, TestCase

### Community 12 - "Model BelongsTo Relationships"
Cohesion: 0.10
Nodes (4): EmployeeSalaryComponent, InvoiceItem, PayrollItem, StockMovement

### Community 13 - "Generic Master CRUD & Seeders"
Cohesion: 0.15
Nodes (4): MasterResource, DatabaseSeeder, MasterDataSeeder, Master Data (7 Tabel) & Referensi Tarif Pajak/BPJS (4 Tabel) via /master/{resource}

### Community 14 - "Payroll Index & Payslip Queue"
Cohesion: 0.11
Nodes (5): SendPayslipJob, {closure#1}(), PayslipDelivery, PayslipDeliveryPolicy, State Diagram D1: Status Pengiriman Slip Gaji (queued -> sent / failed -> queued)

### Community 15 - "Payroll Tax & BPJS Reference Models"
Cohesion: 0.13
Nodes (10): BpjsRate, PtkpRate, TaxBracket, TaxTerRate, {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+2 more)

### Community 17 - "Payslip Service & Payroll FR-04"
Cohesion: 0.26
Nodes (9): PayslipService, FR-04: Modul Payroll TER/Pasal 17/BPJS, Penguncian, Arsip PDF & Email Signed URL 168 Jam, Include Stereotype: Catat ActivityLog (UC-10, UC-15, UC-17), Include Stereotype: Generate & Arsip PDF Privat (UC-10, UC-15), UC-08 s.d. UC-12: Modul Payroll & Slip Gaji (Komponen/Periode, TER/Pasal 17/BPJS, Penguncian, Queue & Unduh Signed URL), Swimlane 3: Siklus Payroll (TER Jan–Nov vs Pasal 17 Des), Penguncian & Queue Slip, Sequence Diagram A: Perhitungan Payroll, Penguncian, Queue Slip & Unduhan Signed URL 168 Jam, Pengiriman Email Slip Gaji via Queue & Signed URL 168 Jam (/payslips/{payroll}/download) (+1 more)

### Community 18 - "Dashboard KPIs & Product Stock"
Cohesion: 0.15
Nodes (8): {closure#1}(), {closure#2}(), DashboardIndex, {closure#3}(), Product, FR-02: Dashboard Adaptif Per-Role (/dashboard), UC-02: Lihat Dashboard Adaptif Role (/dashboard), Dashboard Adaptif Per-Role (/dashboard)

### Community 20 - "Invoice Model & PDF Streaming"
Cohesion: 0.17
Nodes (5): {closure#2}(), Invoice, {closure#2}(), State Diagram C: Siklus Status Invoice (draft -> terkirim -> sebagian / lunas / batal), Siklus Invoice (INV/YYYYMM/XXXX), Pengurangan Stok, Pembayaran & Pembatalan (/invoices)

### Community 21 - "Payroll Calculator & Period Logic"
Cohesion: 0.31
Nodes (4): PayrollPeriod, {closure#1}(), PayrollCalculator, Alur Pengelolaan Payroll Bulanan, TER, Rekonsiliasi Pasal 17 & BPJS (/payroll)

### Community 22 - "Payments & Inventory Service Logic"
Cohesion: 0.15
Nodes (5): Payment, {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}()

### Community 25 - "RBAC Personas & Access Matrix"
Cohesion: 0.23
Nodes (13): Gudang, HrPayroll, Karyawan, Keuangan, SuperAdmin, Persona Gudang (gudang, text-bg-warning), Persona HR/Payroll (hr_payroll, text-bg-success), Persona Karyawan (karyawan, text-bg-secondary) (+5 more)

### Community 26 - "Payroll Locking & State Policies"
Cohesion: 0.19
Nodes (4): PayrollPeriodPolicy, PayrollPolicy, Lapisan Keamanan & Otorisasi (27 Laravel Policies & ActivityLog::record), State Diagram B: Siklus Status Periode & Baris Payroll (draft -> disetujui [terkunci] -> dibayar)

### Community 27 - "Stock Inventory UI Component"
Cohesion: 0.18
Nodes (3): StockIndex, UC-13: Catat Mutasi Stok In / Out / Adjustment, Manajemen Stok Produk & Mutasi In/Out/Adjustment (/inventory/stocks)

### Community 30 - "Customer Encryption & Schema Tests"
Cohesion: 0.18
Nodes (3): Customer, Fase 2: Migrasi 27 Tabel ERD, Enkripsi Sensitif & CRUD MasterResource, Phase2SchemaAndMasterTest

### Community 31 - "Payroll Blade View Bindings"
Cohesion: 0.18
Nodes (10): approvePeriod, calculatePeriod, markPaidPeriod, openComponentModal, openPeriodModal, removeEmployeeComponent, closeModals, openDetail (+2 more)

### Community 32 - "Invoice Blade View Bindings"
Cohesion: 0.20
Nodes (9): addItem, cancelInvoice, deleteDraft, removeItem, closeModals, openCreate, openDetail, openEdit (+1 more)

### Community 33 - "Activity Log Pagination & Policy"
Cohesion: 0.27
Nodes (5): ActivityLogIndex, ActivityLogPolicy, FR-08: Administrasi Pengguna (/users) & Activity Log Khusus Super Admin (/activity-logs), UC-19: Kelola Pengguna & Lihat Activity Log, Administrasi Pengguna (/users) & Activity Log Khusus Super Admin (/activity-logs)

### Community 36 - "Invoice/Stock Seeder & Atomicity"
Cohesion: 0.38
Nodes (4): InventoryService, InvoiceService, InventoryAndInvoiceSeeder, Fase 5: Modul Stok & Invoice Transaksional

### Community 37 - "System Design Docs Index"
Cohesion: 0.58
Nodes (10): 01-PRD.md — Product Requirements Document (PRD), 03-DFD.md — Data Flow Diagram (DFD Level 0 & Level 1), 04-USE-CASE-DIAGRAM.md — Use Case Diagram & Spesifikasi Use Case (UC-01–UC-19), 05-ACTIVITY-DIAGRAM.md — Activity Diagram Alur Bisnis Utama (5 Swimlane), 06-ARSITEKTUR-DAN-STATE-SEQUENCE.md — Arsitektur Sistem, State Diagram & Sequence Diagram, docs/README.md — Indeks Dokumentasi Perancangan Sistem, Peta 6 Dokumen Rekayasa & Perancangan Sistem (01-PRD s.d. 06-ARSITEKTUR), PANDUAN-PENGGUNAAN.md — Panduan Penggunaan Aplikasi (+2 more)

### Community 38 - "Leave & Overtime Models"
Cohesion: 0.22
Nodes (3): LeaveRequest, Overtime, State Diagram A: Siklus Status Cuti & Lembur (pending -> disetujui / ditolak / dihapus)

### Community 39 - "PRD Specification & ERD Baseline"
Cohesion: 0.42
Nodes (8): Ringkasan Eksekutif & 3 Sasaran Utama Integrasi Sistem, Kamus Data Store DFD Level 1 (D1–D10: 27 Tabel Domain, Disk Private & Jobs), prd-erd-sistem-operasional.md — PRD & ERD Sistem Operasional dan Administrasi, PRD 7 Fitur Utama (HRIS, Payroll, Slip Gaji, Arsip, Stok, Invoice, Dashboard), ERD Domain Arsip Polimorfik & Audit (document_categories, documents, activity_logs), ERD Domain HRIS (users, departments, positions, employees, attendances, leave_requests, overtimes), ERD Domain Payroll & Tarif (salary_components, employee_salary_components, payroll_periods, payrolls, payroll_items, payslip_deliveries, tax_ter_rates, tax_brackets, ptkp_rates, bpjs_rates), ERD Domain Operasional (suppliers, products, stock_movements, customers, invoices, invoice_items, payments)

### Community 40 - "ERD Domains & Data Dictionary"
Cohesion: 0.61
Nodes (7): 02-ERD.md — Entity Relationship Diagram (ERD) & Kamus Data (27 Tabel Domain), ERD Domain E: Arsip Dokumen (document_categories, documents), ERD Domain A: Autentikasi, Pengguna & Audit Log (users, activity_logs + Tabel Infrastruktur Laravel), ERD Domain B: HRIS (departments, positions, employees, attendances, leave_requests, overtimes), ERD Domain D: Operasional Stok & Invoice (suppliers, products, stock_movements, customers, invoices, invoice_items, payments), ERD Domain C: Payroll & Referensi Tarif Pajak/BPJS (10 Tabel: salary_components s.d. bpjs_rates), Relasi Polimorfik stock_movements (source_type, source_id -> Invoice)

### Community 42 - "Stock & Invoice Workflows FR-05"
Cohesion: 0.61
Nodes (4): FR-05: Modul Stok Anti-Negatif & Siklus Invoice Transaksional (/inventory/stocks, /invoices), UC-14 s.d. UC-16: Siklus Penuh Invoice (Draft INV/YYYYMM/XXXX, Kirim Potong Stok + Arsip PDF, Pembayaran & Batal), Swimlane 4: Stok Produk, Pengiriman/Pembatalan Invoice & Pembayaran Piutang, Sequence Diagram B: Pengiriman Invoice, Pemotongan Stok Atomik & Pembatalan Pengembalian Stok

### Community 44 - "Attendance Blade View Bindings"
Cohesion: 0.29
Nodes (6): checkIn, checkOut, closeModal, delete, openCreate, openEdit

### Community 46 - "DFD Level 0 & Level 1 Processes"
Cohesion: 0.67
Nodes (7): DFD Level 0 — Context Diagram (Proses 0 Sistem Operasional & 7 Entitas Eksternal), DFD 2.0 — Pengelolaan HRIS (Pegawai, Absen, Cuti, Lembur), DFD 3.0 — Perhitungan Payroll, PPh 21, BPJS & Slip PDF, DFD 4.0 — Manajemen Master & Mutasi Stok Gudang, DFD 5.0 — Pengelolaan Invoice, Pembayaran & Piutang, DFD 6.0 — Manajemen Arsip Privat & Versi Dokumen, DFD 7.0 — Dashboard Adaptif & Audit Activity Log

### Community 50 - "Employee Blade View Bindings"
Cohesion: 0.33
Nodes (5): closeModal, delete, openCreate, openDetail, openEdit

### Community 52 - "Archive Blade View Bindings"
Cohesion: 0.40
Nodes (4): openNewVersion, openUpload, closeModal, delete

### Community 53 - "Leave Request Blade View"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, setStatus

### Community 54 - "Overtime Blade View Bindings"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, setStatus

### Community 55 - "Master Data Blade View"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, openEdit

### Community 56 - "User Management Blade View"
Cohesion: 0.40
Nodes (4): closeModal, delete, openCreate, openEdit

## Knowledge Gaps
- **54 isolated node(s):** `loginDemo`, `approvePeriod`, `calculatePeriod`, `markPaidPeriod`, `openComponentModal` (+49 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 369 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User Model & Access Policy` to `Archive Documents & PDF Export`, `RBAC Role Policies Registry`, `HRIS Components & Audit Trail`, `Web Routes, Auth & Profile`, `HRIS & Record Ownership Policies`, `Composer Config & UserFactory`, `Employee & Master Domain Models`, `Organization Seeders & Config Tests`, `Model BelongsTo Relationships`, `Payroll Index & Payslip Queue`, `Livewire Component Base Pages`, `Payslip Service & Payroll FR-04`, `Dashboard KPIs & Product Stock`, `Invoice Model & PDF Streaming`, `Payments & Inventory Service Logic`, `Payroll Locking & State Policies`, `Stock Inventory UI Component`, `Payroll Model & Delivery Links`, `Activity Log Pagination & Policy`, `Employee File Closures`, `Invoice/Stock Seeder & Atomicity`, `PRD Specification & ERD Baseline`, `ERD Domains & Data Dictionary`, `Stock & Invoice Workflows FR-05`, `Attendance Route Closures`, `Invoice Transition & Guard Policy`, `Append-Only Stock Movement Policy`?**
  _High betweenness centrality (0.122) - this node is a cross-community bridge._
- **Are the 6 inferred relationships involving `User` (e.g. with `FR-02: Dashboard Adaptif Per-Role (/dashboard)` and `FR-08: Administrasi Pengguna (/users) & Activity Log Khusus Super Admin (/activity-logs)`) actually correct?**
  _`User` has 6 INFERRED edges - model-reasoned connections that need verification._
- **What connects `loginDemo`, `approvePeriod`, `calculatePeriod` to the rest of the system?**
  _54 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Database Schema Migrations` be split into smaller, more focused modules?**
  _Cohesion score 0.05070422535211268 - nodes in this community are weakly interconnected._
- **Why does `UserRole` connect `RBAC Role Policies Registry` to `Database Schema Migrations`, `Archive Documents & PDF Export`, `Bootstrap 5 Stack & App Shell`, `Web Routes, Auth & Profile`, `HRIS & Record Ownership Policies`, `Composer Config & UserFactory`, `Employee & Master Domain Models`, `User Model & Access Policy`, `Organization Seeders & Config Tests`, `Payroll Index & Payslip Queue`, `DFD Level 0 & Level 1 Processes`, `Livewire Component Base Pages`, `Invoice Transition & Guard Policy`, `Dashboard KPIs & Product Stock`, `Append-Only Stock Movement Policy`, `Super Admin User Management UI`, `RBAC Personas & Access Matrix`, `Payroll Locking & State Policies`?**
  _High betweenness centrality (0.092) - this node is a cross-community bridge._
- **Are the 5 inferred relationships involving `UserRole` (e.g. with `DFD Level 0 — Context Diagram (Proses 0 Sistem Operasional & 7 Entitas Eksternal)` and `Matriks Hak Akses per Role (5 Role x 8 Kelompok Fitur)`) actually correct?**
  _`UserRole` has 5 INFERRED edges - model-reasoned connections that need verification._
- **Should `Archive Documents & PDF Export` be split into smaller, more focused modules?**
  _Cohesion score 0.05794556628621598 - nodes in this community are weakly interconnected._