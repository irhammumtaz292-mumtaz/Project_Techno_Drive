# Techno Drive v2

Sistem manajemen proyek pengujian PT Techno Drive Engineering. Spesifikasi lengkap: [`docs/SPEC.md`](docs/SPEC.md).

**Status:** Tahap 1 (bersih dan fondasi) selesai. Modul quotation (Tahap 2) dan konversi/laporan/dashboard (Tahap 3) belum dibuat. Karena itu proyek belum bisa dibuat dari aplikasi; data proyek hanya lewat seeder/tinker sampai Tahap 3.

## Menjalankan
```bash
composer install
cp .env.example .env && php artisan key:generate
# isi SEED_DEFAULT_PASSWORD di .env
touch database/database.sqlite   # bila DB_CONNECTION=sqlite
php artisan migrate:fresh --seed
php artisan serve
```
Login: `supervisor@`, `directur@`, `staff@`, `finance@`, `logistik@` + `technodrive.com`.
Scheduler (pengingat deadline laporan, 08:00): `php artisan schedule:work`.

## Alur sistem (target)
RFQ → analisis scope (rencana + verifikasi alat/biaya/pembayaran) → draft → approval Director → kirim (swasta / e-proc) → deal / nego / closed lost → konversi otomatis jadi proyek → staf upload laporan → Supervisor review → Completed.
