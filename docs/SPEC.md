# SPEC

## 1. Tujuan dan alur
Sistem manajemen proyek pengujian PT Techno Drive Engineering. Proyek TIDAK bisa dibuat manual: proyek lahir otomatis dari quotation yang selesai. PO dan SPK dihapus total.
Alur (Opsi A — pengajuan/PO terjadi di luar sistem): Supervisor isi/revisi quotation (scope + rencana pelaksanaan) -> 3 verifikasi (alat, biaya, pembayaran) -> draft -> approval Director -> deal (versi terkunci) -> konversi otomatis jadi proyek -> staf upload laporan -> Supervisor review -> proyek selesai.

## 2. Tetap seperti asli (jangan diubah perilakunya)
- Auth/login, RoleMiddleware, User::hasRole, kelima role beserta alias.
- CRUD customers, end_users, staffs (Supervisor).
- Modul alat uji: Logistics CRUD + toggle status; Supervisor/Director/Logistics boleh lihat.
- Notifikasi database + scheduler pengingat deadline laporan (H-3/H-1/H0, eskalasi telat ke Supervisor dan Director).
- Tema Nalika hitam-oren-putih.

## 3. Dihapus
- PO dan SPK: SpkController, StoreSpkRequest, RejectSpkRequest, SpkPolicy, model Spk dan PurchaseOrder, LetterNumberService, view spks/* dan projects/po_pdf, route spks.* dan projects.download-po, migrasi purchase_orders dan spks, semua menu terkait.
- Verifikasi pembayaran di proyek: route payment.index dan projects.update-payment, view payment_index, kolom projects.status_pembayaran.
- Form registrasi proyek manual: route projects.create dan projects.store, view projects/create.
- Tabel testing_tools, model TestingTool, MasterController, route /tools/*: digabung ke test_equipments (menu "Alat Uji" tunggal, hak akses role sama dengan route equipments).
- Tidak dibawa: .env*, database.sqlite, vendor, node_modules, public/industrial, layouts/sidebar.blade.php dan dashboard.blade.php (verifikasi dulu dengan grep bahwa tak dipakai).
- Paket barryvdh/laravel-dompdf DIPERTAHANKAN, hanya untuk PDF quotation versi terkunci.

## 4. Database akhir (migrasi ditulis ulang bersih, satu create per tabel)
Dipertahankan: users (role string(50) default 'Staff'), sessions, password_reset_tokens, cache, jobs, notifications, customers, end_users, project_user, project_test_equipment.
- test_equipments: name, brand_model, unit_count default 1, serial_number unique, status string default 'Tersedia' (Tersedia|Sedang Dipinjam|Sedang dipakai|Perbaikan|Kalibrasi), calibration_expiry null.
- projects: customer_id, end_user_id, pic_id null, quotation_id UNIQUE, name, description, progress_notes, tgl_mulai, tgl_selesai, tgl_jatuh_tempo_kontrak, deadline_laporan, status_pekerjaan (On Progress|Completed), nilai_pekerjaan decimal(15,2).
- final_reports: project_id, user_id, file_path, upload_date, status (Pending|Approved|Rejected), reviewed_by null, reviewed_at null, reject_reason null.
Baru:
- quotations: no_quotation unique, judul, customer_id, end_user_id, status, valid_until, total decimal(15,2), lost_reason null, created_by, approved_by null, approved_at null.
- quotation_versions: quotation_id, version_no (unique per quotation), snapshot json {scope, items[{deskripsi,qty,satuan,harga_satuan,biaya_satuan}], termin, asumsi, exclusion, ppn_mode, rencana{pic_id,staff_ids[],equipment_ids[],tgl_mulai,tgl_selesai,tgl_jatuh_tempo_kontrak,deadline_laporan}}, total, margin_percent, locked_at null, created_by.
- quotation_verifications: quotation_id, jenis (alat|biaya|pembayaran), status (pending|verified|rejected), verified_by null, verified_at null, catatan, file_path null; unique(quotation_id, jenis).
- quotation_logs: quotation_id, user_id, event, data json null, file_path null. Append-only: tidak ada route edit/hapus.
- number_sequences: kunci (mis. QT-2026), last_number. Dipakai dengan lockForUpdate di dalam transaksi.

## 5. Status quotation dan transisi (satu enum + satu service QuotationWorkflow; transisi di luar tabel ditolak)
scope -> draft: ketiga verifikasi 'verified'.
draft -> menunggu_approval: Supervisor submit; margin >= config min_margin_percent.
menunggu_approval -> deal: Director approve; versi dikunci (locked_at). -> draft: Director reject (alasan wajib).
scope / draft / deal -> closed_lost (alasan wajib).
deal -> converted: konversi ke proyek (Tahap 3).
scope / draft / menunggu_approval -> expired: otomatis oleh scheduler setelah valid_until (Tahap 3).
Versi yang sudah dikunci tidak boleh diubah; revisi oleh Supervisor = versi baru (kembali ke scope, verifikasi terkait direset).

## 6. Akses quotation per role (pakai pola route group role: yang ada)
- Supervisor: buat/ubah/revisi quotation (scope, rencana, draft, versi baru), submit approval, tandai closed lost, konversi ke proyek, lihat semua.
- Logistics: verifikasi 'alat'. Aturan (dipindah dari ProjectController@store lama): alat berstatus Tersedia, kalibrasi belum kedaluwarsa pada tanggal pelaksanaan, tidak bentrok jadwal dengan proyek On Progress atau quotation berstatus deal yang belum converted. Draft tidak mengunci alat.
- Finance: verifikasi 'biaya' (margin >= minimum, status pajak jelas) dan 'pembayaran' (unggah/cek bukti pembayaran klien).
- Director: approve/reject draft, lihat pipeline.
- Staff: tidak punya akses quotation.
- Pembuat quotation tidak boleh memverifikasi atau meng-approve quotation miliknya sendiri (cek di server).
- Perubahan yang memengaruhi suatu verifikasi (alat/tanggal/staf -> alat; total/margin/item -> biaya; total -> pembayaran) mereset verifikasi terkait ke 'pending' dan dicatat di quotation_logs. Deal dan konversi diblokir bila belum ketiganya 'verified'.
- Nomor: NNN/TD/QT/<romawi bulan>/<tahun> via number_sequences + lockForUpdate (bukan MAX(id)+1).
- config/quotation.php: min_margin_percent=10, valid_days=30, reminder_days=[3,1,0].
- File (bukti pembayaran, lampiran): disk privat, mimes pdf/jpg/png, maks 5 MB, unduh lewat controller + QuotationPolicy.

## 7. TAHAP 1: Bersih dan fondasi
1. Salin Project_Techno_Drive/ ke techno-drive-v2/ tanpa item "tidak dibawa" (bagian 3). Pastikan .gitignore mencakup .env*, *.sqlite, vendor, node_modules.
2. Hapus semua yang ada di bagian 3 dan semua referensinya (ProjectController, DashboardController, Project model, routes/web.php, layouts/app+navbar, views projects/*, dashboard/index, composer.json). Hapus aset nalika yang tidak dipakai HANYA setelah grep memastikan tidak direferensi layout/view.
3. Tulis ulang migrasi sesuai bagian 4 (hanya yang ada di tahap 1: tabel dipertahankan + test_equipments + projects + final_reports; tabel quotation di Tahap 2). Tanpa DB::statement khusus MySQL.
4. Gabung testing_tools ke test_equipments (TestEquipmentController, views equipments/*, menu).
5. Seeder: kelima user dengan email lama; password dari env SEED_DEFAULT_PASSWORD (tanpa hardcode).
6. .env.example: APP_LOCALE=id, APP_TIMEZONE=Asia/Jakarta (scheduler 08:00 mengikuti timezone app).
7. Tema: pertahankan public/nalika/css/techno-drive-theme.css. Palet #111111 (hitam), #FF5500 (oren), #FFFFFF/#F8F9FA (putih); area konten dominan putih; sidebar hitam dengan teks putih. Pindahkan warna inline di Blade ke CSS variable.
8. Dashboard sementara: hapus kartu pembayaran; "tugas saya" staf tidak lagi menyaring Paid.
Selesai bila: php -l semua file PHP bersih; php artisan migrate:fresh --seed jalan di sqlite; login kelima role berhasil; grep -ri "spk|purchase|no_po|status_pembayaran|testing_tools" app routes resources database config -> kosong.

## 8. TAHAP 2: Modul quotation (setelah perintah "lanjut tahap 2")
Migrasi + model + enum status + QuotationWorkflow + QuotationPolicy + FormRequest + controller + view (index dengan filter status, form scope+rencana & revisi, show dengan timeline log, panel verifikasi, pemilih versi) + cetak PDF versi terkunci (dompdf) + menu per role + PHPUnit feature test: transisi valid/invalid, akses per role (termasuk Staff ditolak), larangan verifikasi/approve milik sendiri, reset verifikasi saat perubahan, nomor unik, unduh file tanpa otorisasi ditolak.

## 9. TAHAP 3: Konversi, laporan staf, dashboard (setelah "lanjut tahap 3")
1. ProjectConversionService::convert(Quotation) dalam DB::transaction + lockForUpdate pada baris quotation. Guard: status deal, tiga verifikasi verified, belum converted. CEK ULANG alat (status, kalibrasi, bentrok) dan staf (role Staff, ada). Buat project dari versi terakhir (name=judul, description=scope, nilai_pekerjaan=total, quotation_id), attach staf dan alat, set alat 'Sedang Dipinjam', status quotation converted, catat log. Gagal = rollback + pesan jelas. Idempoten (unique quotation_id).
2. Laporan akhir: staf yang ditugaskan upload (proyek On Progress; pdf/doc/docx maks 10 MB; disk privat). Supervisor approve/reject (alasan wajib). Approve: project Completed, alat kembali 'Tersedia' hanya bila tidak dipakai proyek On Progress lain. Notifikasi database: Supervisor saat upload; staf saat disetujui/ditolak.
3. Scheduler 08:00 (routes/console.php, pola yang ada): pengingat valid_until, submit_deadline, vendor berlaku_sampai; auto-expire; eskalasi telat ke Supervisor dan Director. Pengingat deadline laporan lama tetap.
4. Dashboard per role: pipeline per status + nilai pipeline + win rate (deal / (deal + closed_lost)); antrean verifikasi (Logistics: alat; Finance: biaya dan pembayaran); antrean approval (Director); staf: tugas saya dan laporan mendekati deadline. Menu "Pending Reports" Director harus benar-benar memfilter proyek terlambat.
5. Halaman proyek menampilkan tautan ke quotation sumber. README singkat berisi alur sistem.
Selesai bila skenario end-to-end lolos (sebagai test): RFQ -> verifikasi 3 jenis -> approval -> kirim -> nego -> deal -> konversi -> staf upload -> approve -> Completed.

## 10. Larangan
Jangan menambah/mengubah role. Jangan ubah RoleMiddleware. Jangan simpan kredensial e-proc atau mengotomasi portal e-proc. Jangan membuka isi .env. Jangan menambah fitur di luar daftar ini; temuan lain cukup dicatat di akhir ringkasan tahap.

## 11. [ASUMSI] (ubah di sini bila salah)
- "Pembayaran" yang diverifikasi di fase scope = bukti pembayaran dari klien (DP/pelunasan) yang dicatat Finance.
- min_margin_percent = 10 adalah placeholder.
- Review laporan akhir dilakukan Supervisor.

## 12. Status implementasi aktual (terverifikasi)
- **Database**: `project_test_equipment` memiliki kolom `qty` (`2026_12_01_000001_add_qty_to_project_test_equipment_table.php`). `quotation_versions.snapshot.rencana` menyimpan `equipment_ids`, `equipment_quantities`, dan `equipments[{equipment_id, quantity}]`.
- **Equipment Availability & Allocation**: Terpusat di `App\Services\EquipmentAvailabilityService`. Kapasitas dihitung dari `unit_count - (alokasi proyek aktif overlap + reservasi quotation deal overlap)`. Status global `Sedang Dipinjam` tidak memblokir jadwal non-overlap; `Perbaikan` dan `Kalibrasi` memblokir alokasi.
- **Konversi**: `ProjectConversionService::convert()` memeriksa idempotency (`CONVERTED` -> kembalikan project existing), memvalidasi seluruh `staff_ids` & `pic_id`, mengunci baris `test_equipments` dengan `lockForUpdate()`, memindahkan reservasi menjadi alokasi pivot `qty`, dan mengirim notifikasi role.
- **Final Report & Completion**: `ProjectController::uploadFinalReport()` hanya menerima `pdf,doc,docx` maks 10 MB saat proyek `On Progress`. `ProjectController::reviewFinalReport()` (khusus Supervisor) dijalankan dalam `DB::transaction` dengan `lockForUpdate()`: `Approved` otomatis menyelesaikan proyek (`Completed`) dan menyinkronkan status alat proyek terkait; endpoint `projects.complete` manual telah dihapus.
- **Gap tersisa**: Scheduler auto-expire/reminder quotation (`routes/console.php`) dan dashboard pipeline/antrean peran (`DashboardController`) belum diimplementasikan penuh.
