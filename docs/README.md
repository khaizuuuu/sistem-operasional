# Dokumentasi Perancangan Sistem — Sistem Operasional & Administrasi Perusahaan

Folder ini berisi dokumentasi lengkap **rekayasa dan perancangan sistem** (*Software Engineering & System Design*) untuk aplikasi **Sistem Operasional dan Administrasi Perusahaan** berbasis **Laravel 13**, **Livewire 4**, **Bootstrap 5.3**, **MySQL 8 / MariaDB**, dan **Queue Database**. Seluruh spesifikasi, skema tabel, aturan otorisasi, formula perhitungan, dan diagram alur di dalamnya diselaraskan langsung dengan implementasi kode aktual pada repository ini.

---

## Daftar Dokumen Perancangan (`docs/`)

| No. | Dokumen | Fokus Isi & Diagram |
| --- | --- | --- |
| 01 | [Product Requirements Document (PRD)](01-PRD.md) | Latar belakang, tujuan sistem, arsitektur teknologi, persona & RBAC 5 role (`UserRole`), daftar kebutuhan fungsional (`FR-01` s.d. `FR-08`), aturan bisnis, dan kebutuhan non-fungsional keamanan/keandalan. |
| 02 | [Entity Relationship Diagram (ERD) & Kamus Data](02-ERD.md) | Diagram `erDiagram` 27 tabel domain + tabel infrastruktur Laravel, spesifikasi kolom, tipe data `DECIMAL`, indeks, relasi polimorfik, kolom terenkripsi, dan aturan `ON DELETE`. |
| 03 | [Data Flow Diagram (DFD Level 0 & Level 1)](03-DFD.md) | Context Diagram (Level 0), dekomposisi proses Level 1 (`1.0` s.d. `7.0`), external entities, data stores (`D1`–`D12`), serta kamus aliran data. |
| 04 | [Use Case Diagram & Spesifikasi Use Case](04-USE-CASE-DIAGRAM.md) | Pemetaan aktor 5 role + Queue Worker, diagram use case per modul, relasi `<<include>>` & `<<extend>>`, serta skenario detail & policy guard tiap use case utama. |
| 05 | [Activity Diagram Alur Bisnis](05-ACTIVITY-DIAGRAM.md) | Swimlane activity diagram untuk Login/Demo/Lockout, Absensi & Persetujuan Cuti/Lembur, Payroll TER/Pasal 17 + Queue Slip Gaji, Siklus Invoice–Stok–Pembayaran, dan Manajemen Arsip. |
| 06 | [Arsitektur Sistem, State & Sequence Diagram](06-ARSITEKTUR-DAN-STATE-SEQUENCE.md) | Arsitektur berlapis aplikasi, frontend Bootstrap 5.3 collapsible sidebar, `stateDiagram-v2` transisi status entitas, `sequenceDiagram` transaksi kritis, serta profil keamanan & verifikasi pengujian. |

---

## Dokumen Pendukung Repository
- [`../README.md`](../README.md) — Ringkasan fase implementasi, prasyarat lingkungan, instalasi lokal, dan perintah pengujian.
- [`../PANDUAN-PENGGUNAAN.md`](../PANDUAN-PENGGUNAAN.md) — Panduan operasional langkah demi langkah untuk setiap menu dan peran pengguna.
- [`../prd-erd-sistem-operasional.md`](../prd-erd-sistem-operasional.md) — Ringkasan awal PRD & ERD proyek.
- [`../graphify-out/GRAPH_REPORT.md`](../graphify-out/GRAPH_REPORT.md) — Laporan peta graf keterkaitan modul kode dan dokumentasi.
