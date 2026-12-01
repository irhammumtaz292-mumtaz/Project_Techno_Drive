# CLAUDE.md — Techno Drive v2

Dokumen spesifikasi utama: [`docs/SPEC.md`](docs/SPEC.md). README menjelaskan ringkasan aplikasi dan cara menjalankannya.

## Cara bekerja

- Baca `docs/SPEC.md` dan implementasi terkait sebelum mengubah kode.
- Jangan mengasumsikan nama kolom, relasi, route, dependency, atau perilaku yang belum diverifikasi dari source code/migration.
- Jika aturan bisnis belum jelas, tanyakan sebelum implementasi.
- Jangan mengubah kode di luar ruang lingkup tugas yang diminta.
- Setelah perubahan, jalankan test yang relevan dan laporkan test yang tidak dapat dijalankan.
- Jika menemukan ketidaksesuaian antara SPEC dan kode, tandai sebagai gap; jangan menyatakan fitur sudah selesai hanya karena tertulis di SPEC.

## Tech stack yang terdeteksi

- PHP ^8.2, Laravel ^12
- SQLite untuk development/test
- Blade, CSS, Vite
- `barryvdh/laravel-dompdf` untuk PDF quotation
- PHPUnit ^11

## Aturan bisnis dan batasan utama

- Jangan menambah atau mengubah lima role yang sudah ada: Supervisor, Director, Staff, Finance, dan Logistics beserta alias yang digunakan aplikasi.
- Jangan mengubah perilaku `RoleMiddleware` atau `User::hasRole()` tanpa instruksi eksplisit.
- Proyek hanya dibuat melalui konversi quotation berstatus `deal`; tidak ada pembuatan proyek manual.
- PO dan SPK berada di luar sistem. Jangan menambahkan modul PO/SPK atau otomasi portal e-proc.
- Final Report yang disetujui Supervisor harus menyelesaikan proyek secara otomatis (`Completed`). Jika ditolak, proyek tetap `On Progress`.
- Ketersediaan alat uji dihitung berdasarkan kapasitas unit dan rentang tanggal. Total unit yang dialokasikan pada jadwal yang saling tumpang tindih tidak boleh melebihi `unit_count`. Jangan menganggap satu record alat selalu hanya boleh terhubung ke satu proyek aktif.
- Status kondisi alat seperti `Perbaikan` atau `Kalibrasi` harus tetap menjadi penghalang alokasi sesuai aturan di `docs/SPEC.md`.
- File upload disimpan di disk privat dan hanya boleh diunduh melalui controller dengan pemeriksaan otorisasi serta kepemilikan relasi.
- Jangan membuka atau menampilkan isi `.env`. Gunakan `.env.example` untuk memeriksa nama konfigurasi.
- Jangan menyimpan kredensial e-proc atau membuat otomasi portal e-proc.

## Konvensi implementasi

- Ikuti pola MVC dan Service Layer yang sudah ada. Business logic workflow ditempatkan di service, bukan ditumpuk di controller.
- Gunakan Form Request untuk validasi input yang kompleks.
- Gunakan Policy/authorization server-side; middleware route bukan pengganti pemeriksaan otorisasi pada operasi sensitif.
- Gunakan `DB::transaction()` untuk operasi multi-tabel dan `lockForUpdate()`/mekanisme locking yang sesuai untuk proses yang rentan race condition.
- Migrasi harus kompatibel dengan database yang didukung project; hindari SQL khusus MySQL jika tidak diperlukan.
- Jangan menyimpan status sebagai enum database native; ikuti pola string dan PHP Enum yang sudah digunakan.
- Warna Blade mengikuti CSS variable pada tema Techno Drive, bukan hex inline.
- File privat diunduh melalui controller; jangan membuat URL publik untuk dokumen sensitif.
- Scheduler mengikuti timezone aplikasi (`Asia/Jakarta` pada konfigurasi yang ditetapkan).

## Catatan gap yang diketahui

1. Scheduler yang terlihat saat ini mengirim pengingat deadline laporan dan eskalasi keterlambatan; auto-expire quotation dan reminder quotation belum terimplementasi pada scheduler tersebut.
2. Dashboard saat ini berisi ringkasan proyek dan tugas Staff; dashboard pipeline quotation/antrean verifikasi/approval belum lengkap sesuai target SPEC.

(Gap sebelumnya terkait `reviewFinalReport()`, `project_test_equipment.qty`, `EquipmentAvailabilityService`, dan guard idempotency `ProjectConversionService` telah diselesaikan.)

Jangan memperbaiki gap di atas secara otomatis ketika mengerjakan tugas lain. Kerjakan hanya jika termasuk ruang lingkup yang diminta.
