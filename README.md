# Techno Drive v2

Aplikasi manajemen quotation dan proyek pengujian PT Techno Drive Engineering. Dokumen spesifikasi dan aturan bisnis lengkap berada di [`docs/SPEC.md`](docs/SPEC.md); instruksi kerja untuk pengembangan berada di [`CLAUDE.md`](CLAUDE.md).

## Status implementasi

Project telah memiliki fondasi Laravel, master data, inventori alat uji, modul quotation, verifikasi tiga pihak, approval Director, konversi quotation menjadi proyek, upload/review Final Report, dashboard ringkas, notifikasi berbasis role, dan pengingat deadline laporan.

- **Equipment Quantity Allocation**: `project_test_equipment.qty` dan `quotation_versions.snapshot.rencana` menyimpan kuantitas alat per proyek/quotation, dengan perhitungan kapasitas terpusat di `EquipmentAvailabilityService` berdasarkan rentang tanggal (`tgl_mulai` s/d `tgl_selesai`).
- **Auto-Complete Proyek**: Approval Final Report (`Approved`) oleh Supervisor otomatis menyelesaikan proyek (`Completed`) dan menyinkronkan kapasitas alat proyek tersebut tanpa mengganggu proyek aktif lainnya.
- **Gap yang masih tersisa**: Dashboard pipeline quotation/win rate/antrean peran serta scheduler auto-expire quotation belum diimplementasikan penuh sesuai `docs/SPEC.md`.

## Alur bisnis utama

1. Supervisor membuat quotation beserta scope, rincian biaya, PIC, Staff, rencana jadwal, dan kebutuhan alat uji.
2. Logistics memverifikasi kebutuhan alat; Finance memverifikasi biaya dan pembayaran. Ketiga verifikasi harus `verified`.
3. Supervisor mengajukan quotation untuk approval Director.
4. Director menyetujui quotation menjadi `deal` atau menolak dan mengembalikannya ke `draft`.
5. Quotation `deal` dikonversi menjadi proyek berdasarkan versi quotation yang terkunci.
6. Staff yang ditugaskan mengunggah Final Report.
7. Supervisor mereview Final Report. Jika `Approved`, proyek otomatis menjadi `Completed`; jika `Rejected`, proyek tetap `On Progress` dan laporan perlu diperbaiki.

Pengajuan/PO pelanggan dilakukan di luar aplikasi. Sistem tidak mengelola PO atau SPK.

## Tech stack

- PHP ^8.2
- Laravel ^12
- SQLite untuk development/test (konfigurasi database dapat disesuaikan)
- Blade, CSS, dan Vite
- `barryvdh/laravel-dompdf` untuk PDF quotation
- PHPUnit ^11

## Menjalankan aplikasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Isi `SEED_DEFAULT_PASSWORD` sesuai kebutuhan pada environment lokal. Jika menggunakan SQLite:

```bash
touch database/database.sqlite
php artisan migrate --seed
```

Jalankan aplikasi:

```bash
php artisan serve
```

Untuk menjalankan test:

```bash
php artisan test
```

Scheduler menjalankan pengingat deadline laporan setiap hari pukul 08:00 mengikuti timezone aplikasi. Pada development, jalankan:

```bash
php artisan schedule:work
```

## Catatan keamanan

- Jangan commit `.env`, database lokal, file upload, atau kredensial.
- File Final Report dan lampiran quotation disimpan pada disk privat dan harus diakses melalui endpoint yang melakukan otorisasi.
- Password akun seeder harus berasal dari environment variable `SEED_DEFAULT_PASSWORD`, bukan hardcode.
