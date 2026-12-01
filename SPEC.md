# SPEC — Techno Drive v2

> Dokumen ini adalah acuan kebutuhan bisnis dan target perilaku aplikasi. Status implementasi aktual dicatat terpisah pada bagian 12 agar kebutuhan yang belum selesai tidak dianggap sudah tersedia.

## 1. Tujuan dan prinsip sistem

Sistem digunakan untuk mengelola quotation dan proyek pengujian PT Techno Drive Engineering.

Prinsip utama:

- Proyek tidak boleh dibuat secara manual. Proyek lahir dari quotation yang sudah berstatus `deal` dan dikonversi melalui workflow aplikasi.
- Pengajuan quotation kepada pelanggan, PO, dan SPK berada di luar aplikasi.
- Alur utama: Supervisor membuat/revisi quotation → verifikasi alat, biaya, dan pembayaran → submit → approval Director → deal → konversi menjadi proyek → Staff mengunggah Final Report → Supervisor mereview → proyek selesai.
- Riwayat versi quotation dan aktivitas workflow harus dapat ditelusuri.
- Ketersediaan alat uji dihitung berdasarkan jumlah unit yang tersedia pada rentang tanggal, bukan hanya berdasarkan status global satu record alat.

## 2. Role dan batas akses

Lima role yang dipertahankan:

| Role | Tanggung jawab utama |
|---|---|
| Supervisor | Master data, membuat/merevisi quotation, submit approval, konversi, review Final Report, melihat proyek |
| Logistics | Mengelola inventori alat uji dan memverifikasi kebutuhan alat pada quotation |
| Finance | Memverifikasi biaya dan pembayaran pada quotation |
| Director | Approve/reject quotation dan memantau proyek/pipeline |
| Staff | Melihat proyek yang ditugaskan dan mengunggah Final Report |

Ketentuan:

- Jangan menambah atau mengubah role maupun alias role yang sudah digunakan aplikasi.
- Pembuat quotation tidak boleh memverifikasi atau meng-approve quotation miliknya sendiri.
- Staff tidak memiliki akses ke modul quotation.
- Staff hanya boleh mengakses proyek yang ditugaskan kepadanya.
- Operasi sensitif harus memiliki otorisasi server-side; jangan hanya mengandalkan visibilitas tombol atau middleware route.

## 3. Modul yang dipertahankan dan dilarang

### Dipertahankan

- Auth/login, `RoleMiddleware`, `User::hasRole()`, dan lima role beserta aliasnya.
- CRUD customers, end_users, dan staffs oleh Supervisor.
- Modul alat uji: CRUD dan pengelolaan kondisi oleh Logistics; daftar/detail dapat dilihat role yang diizinkan.
- Notifikasi database dan pengingat deadline laporan.
- Tema Nalika/Techno Drive hitam-oren-putih.
- PDF quotation menggunakan `barryvdh/laravel-dompdf`.

### Tidak termasuk ruang lingkup

- PO dan SPK, termasuk controller, model, route, view, tabel, nomor dokumen, dan menu terkait.
- Verifikasi pembayaran pada level proyek. Verifikasi pembayaran hanya bagian dari workflow quotation.
- Form pembuatan proyek manual.
- Tabel/model `testing_tools` terpisah; inventori alat menggunakan `test_equipments`.
- Penyimpanan kredensial e-proc atau otomasi portal e-proc.

## 4. Struktur data dan relasi

### 4.1 Master dan proyek

Tabel utama yang digunakan:

- `users`
- `customers`
- `end_users`
- `test_equipments`
- `projects`
- `project_user`
- `project_test_equipment`
- `final_reports`
- tabel infrastruktur Laravel seperti `sessions`, `password_reset_tokens`, `cache`, `jobs`, dan `notifications`.

Relasi konseptual:

- Customer 1:N Quotation dan Project.
- End User 1:N Quotation dan Project.
- Quotation 1:N Quotation Version.
- Quotation 1:3 Quotation Verification (alat, biaya, pembayaran).
- Quotation 1:N Quotation Log.
- Quotation 1:0..1 Project; `projects.quotation_id` harus unik.
- Project N:N Staff melalui `project_user`.
- Project N:N alat uji melalui `project_test_equipment` dengan kuantitas alokasi per proyek.
- Project 1:N Final Report.

### 4.2 Struktur alat uji dan kapasitas

Master alat uji menggunakan `test_equipments`, dengan atribut yang saat ini tersedia:

- `name`
- `brand_model`
- `unit_count` (jumlah unit fisik yang dimiliki; default 1)
- `serial_number` (unique pada record master saat ini)
- `status`
- `calibration_expiry`

**Aturan bisnis terbaru — capacity-based allocation:**

1. Satu record master alat dapat dialokasikan ke lebih dari satu proyek pada waktu yang bersamaan.
2. Setiap proyek/quotation harus menyimpan jumlah unit alat yang dibutuhkan, bukan hanya ID alat.
3. Untuk satu alat dan satu rentang waktu, jumlah seluruh unit yang telah dialokasikan pada proyek aktif dan quotation `deal` yang belum dikonversi tidak boleh melebihi `unit_count`.
4. Rentang jadwal dianggap bertabrakan jika `tanggal_mulai_A <= tanggal_selesai_B` dan `tanggal_selesai_A >= tanggal_mulai_B`. Jadwal yang tidak bertabrakan tidak saling mengurangi kapasitas.
5. Kapasitas tersedia pada rentang tanggal dihitung sebagai `unit_count - total_unit_teralokasi_pada_jadwal_bertumpang_tindih`.
6. Alokasi harus ditolak jika jumlah yang diminta melebihi kapasitas tersedia, jika alat tidak layak digunakan, atau jika kalibrasi kedaluwarsa sebelum jadwal penggunaan berakhir.
7. Status kondisi seperti `Perbaikan` dan `Kalibrasi` memblokir alokasi sesuai kondisi alat. Status `Sedang Dipinjam`/`Sedang dipakai` tidak boleh dijadikan alasan untuk menolak seluruh record apabila masih ada unit yang belum teralokasi.
8. Saat satu proyek selesai, hanya kuantitas yang dialokasikan oleh proyek tersebut yang dilepas. Alokasi proyek lain tetap dihitung.
9. Pemeriksaan kapasitas dan penyimpanan alokasi harus aman terhadap request bersamaan (race condition), misalnya dengan transaction dan locking pada record inventori/alokasi.

Model data target perlu menyimpan kuantitas per alokasi, minimal secara konseptual:

- `project_test_equipment`: `project_id`, `test_equipment_id`, `quantity`.
- Snapshot rencana quotation: daftar kebutuhan alat yang berisi `equipment_id` dan `quantity`.

Nama kolom final dapat diselaraskan dengan konvensi migration saat implementasi, tetapi informasi kuantitas wajib tersimpan dan dapat diaudit. Jangan menganggap struktur saat ini sudah memenuhi aturan ini.

### 4.3 Tabel quotation

Tabel quotation yang digunakan:

- `quotations`: `no_quotation`, `judul`, `customer_id`, `end_user_id`, `status`, `valid_until`, `total`, `lost_reason`, `created_by`, `approved_by`, `approved_at`.
- `quotation_versions`: `quotation_id`, `version_no`, `snapshot` JSON, `total`, `margin_percent`, `locked_at`, `created_by`.
- `quotation_verifications`: `quotation_id`, `jenis`, `status`, `verified_by`, `verified_at`, `catatan`, `file_path`; unique per `quotation_id + jenis`.
- `quotation_logs`: `quotation_id`, `user_id`, `event`, `data`, `file_path`; bersifat append-only.
- `number_sequences`: `kunci`, `last_number` untuk nomor quotation berurutan.

Isi snapshot versi quotation mencakup scope, items, termin, asumsi, exclusion, mode PPN, dan rencana pelaksanaan. Rencana minimal mencakup PIC, Staff, tanggal, serta kebutuhan alat berikut kuantitas unitnya.

### 4.4 Proyek dan laporan akhir

`projects` mencakup customer, end user, PIC, quotation sumber, nama, deskripsi, catatan progres, jadwal, deadline laporan, status pekerjaan, dan nilai pekerjaan.

Status pekerjaan:

- `On Progress`
- `Completed`

`final_reports` mencakup `project_id`, `user_id`, `file_path`, `upload_date`, `status`, `reviewed_by`, `reviewed_at`, dan `reject_reason`.

Status Final Report:

- `Pending`
- `Approved`
- `Rejected`

## 5. Workflow quotation dan status

Status quotation:

- `scope`
- `draft`
- `menunggu_approval`
- `deal`
- `closed_lost`
- `converted`
- `expired`

Transisi yang diizinkan:

| Dari | Ke | Syarat |
|---|---|---|
| `scope` | `draft` | Ketiga verifikasi berstatus `verified` |
| `draft` | `menunggu_approval` | Supervisor submit dan margin memenuhi konfigurasi minimum |
| `menunggu_approval` | `deal` | Director approve; versi terbaru dikunci |
| `menunggu_approval` | `draft` | Director reject dengan alasan wajib |
| `scope` / `draft` / `deal` | `closed_lost` | Alasan wajib |
| `deal` | `converted` | Konversi berhasil menjadi proyek |
| `scope` / `draft` / `menunggu_approval` | `expired` | Masa berlaku habis melalui scheduler |

Ketentuan versioning:

- Versi yang memiliki `locked_at` tidak boleh ditimpa.
- Revisi atas quotation Deal membuat versi baru dan mengembalikan status ke `scope`.
- Verifikasi yang terdampak perubahan harus direset ke `pending` dan dicatat pada `quotation_logs`.
- Draft tidak mengunci kapasitas alat. Quotation `deal` yang belum dikonversi menjadi reservasi kapasitas untuk rentang tanggal dan kuantitas yang diminta.
- Konversi harus memindahkan reservasi quotation menjadi alokasi proyek tanpa menghitung kapasitas dua kali.

Format nomor quotation: `NNN/TD/QT/<romawi bulan>/<tahun>`, dibuat menggunakan `number_sequences` dengan locking dalam transaction, bukan `MAX(id)+1`.

Konfigurasi yang digunakan:

- `min_margin_percent` default 10.
- `valid_days` default 30.
- `reminder_days` `[3, 1, 0]`.

## 6. Verifikasi quotation dan akses per role

- Supervisor: membuat, mengubah, merevisi, submit, menandai Closed Lost, mengonversi, dan melihat quotation.
- Logistics: verifikasi alat. Validasi mencakup kapasitas unit pada tanggal pelaksanaan, status kondisi alat, kalibrasi, proyek aktif, serta quotation Deal lain yang belum dikonversi.
- Finance: verifikasi biaya dan pembayaran. Biaya mencakup margin dan kejelasan pajak; pembayaran mencakup pemeriksaan/unggah bukti pembayaran klien.
- Director: approve/reject dan melihat pipeline.
- Staff: tidak memiliki akses quotation.

Perubahan yang memengaruhi verifikasi:

- Kebutuhan alat, kuantitas alat, jadwal, atau penugasan yang relevan → reset verifikasi alat.
- Item, harga, biaya, margin, atau mode PPN → reset verifikasi biaya.
- Perubahan total → reset verifikasi pembayaran.

Deal dan konversi harus diblokir jika ketiga verifikasi belum `verified`.

File bukti pembayaran/lampiran: disk privat, format PDF/JPG/PNG, maksimal 5 MB, unduh melalui controller dengan otorisasi.

## 7. Konversi quotation menjadi proyek

`ProjectConversionService` bertanggung jawab menjalankan konversi dalam database transaction.

Prasyarat:

- Quotation berstatus `deal`.
- Ketiga verifikasi berstatus `verified`.
- Versi yang digunakan sudah terkunci.
- Data rencana lengkap.
- Staff yang ditugaskan valid dan ber-role Staff.
- Kapasitas alat tersedia untuk kuantitas dan rentang jadwal yang diminta.

Proses:

1. Lock quotation dan resource inventori yang relevan.
2. Periksa kembali status, verifikasi, versi terkunci, Staff, jadwal, kalibrasi, dan kapasitas alat.
3. Buat satu project dengan `quotation_id` unik dari snapshot versi yang disetujui.
4. Simpan penugasan Staff dan alokasi kuantitas alat.
5. Ubah quotation menjadi `converted`.
6. Catat log konversi.
7. Jika ada kegagalan, seluruh operasi rollback dengan pesan yang jelas.

Konversi harus idempoten: pemanggilan ulang terhadap quotation yang sudah converted harus mengembalikan proyek yang sudah ada, bukan membuat proyek kedua atau gagal karena guard status dievaluasi dalam urutan yang salah.

## 8. Final Report dan penyelesaian proyek

### Upload

- Hanya Staff yang ditugaskan pada proyek yang boleh mengunggah Final Report.
- Proyek harus berstatus `On Progress`.
- Format file: PDF, DOC, atau DOCX; maksimal 10 MB.
- File disimpan di disk privat.
- Upload membuat Final Report berstatus `Pending` dan mengirim notifikasi database kepada Supervisor.

### Review Supervisor

- Hanya Supervisor yang boleh mereview Final Report.
- Keputusan `Approved` atau `Rejected`.
- Jika `Rejected`, alasan wajib diisi dan proyek tetap `On Progress`; Staff perlu mengunggah revisi.
- Jika `Approved`, proyek otomatis berubah menjadi `Completed` dalam proses yang konsisten/transaksional.
- Setelah proyek selesai, kuantitas alat yang dialokasikan proyek tersebut dilepas. Unit yang masih dialokasikan proyek lain tidak boleh ikut dilepas.
- Staff yang mengunggah laporan menerima notifikasi ketika laporan disetujui atau ditolak.

Tidak boleh ada kebutuhan untuk menekan tombol penyelesaian proyek secara manual setelah Final Report disetujui.

## 9. Dashboard dan scheduler

Target dashboard:

- Pipeline quotation per status, nilai pipeline, dan win rate (`deal / (deal + closed_lost)`).
- Antrean verifikasi: Logistics untuk alat; Finance untuk biaya dan pembayaran.
- Antrean approval Director.
- Ringkasan proyek berjalan/selesai dan laporan terlambat.
- Staff melihat tugas sendiri dan laporan yang mendekati deadline.
- Pending Reports Director harus memfilter proyek yang benar-benar terlambat.

Target scheduler harian pukul 08:00 sesuai timezone aplikasi:

- Pengingat deadline laporan pada H-3, H-1, dan H0.
- Eskalasi laporan terlambat kepada Supervisor dan Director.
- Pengingat masa berlaku quotation dan auto-expire quotation yang memenuhi syarat.
- Pengingat lain yang secara eksplisit diaktifkan pada konfigurasi workflow.

## 10. File, keamanan, dan otorisasi

- `.env*` (kecuali `.env.example`), database lokal, `vendor`, `node_modules`, dan file upload tidak boleh dimasukkan ke distribusi source.
- Jangan membuka atau menampilkan isi `.env` saat melakukan analisis.
- File privat tidak boleh disajikan melalui URL publik. Download harus melalui controller yang memeriksa role, relasi parent-child, dan hak akses.
- Validasi file harus memeriksa tipe/ukuran sesuai kebutuhan modul.
- Semua perubahan status penting harus dilakukan melalui workflow/service dan dicatat bila relevan.
- Operasi alokasi kapasitas harus tahan terhadap concurrency dan mencegah overbooking.

## 11. Pengujian penerimaan

Minimal skenario yang harus diuji:

1. Transisi status quotation valid dan invalid.
2. Akses setiap role, termasuk penolakan akses quotation oleh Staff.
3. Pembuat quotation tidak dapat memverifikasi atau approve quotation sendiri.
4. Perubahan data mereset verifikasi yang terdampak.
5. Nomor quotation unik pada request bersamaan.
6. Download file privat tanpa otorisasi ditolak.
7. Konversi hanya dapat dilakukan sekali dan idempoten.
8. Kapasitas alat tidak boleh terlampaui pada jadwal yang overlap.
9. Alat dengan `unit_count > 1` dapat dibagi ke beberapa proyek selama total kuantitas overlap tidak melebihi kapasitas.
10. Jadwal yang tidak overlap dapat menggunakan alat yang sama tanpa mengurangi kapasitas pada periode lain.
11. Dua request konversi bersamaan tidak dapat menyebabkan overbooking.
12. Final Report Approved otomatis menyelesaikan proyek dan hanya melepas kuantitas alat milik proyek tersebut.
13. Final Report Rejected mewajibkan alasan dan tidak menyelesaikan proyek.
14. Staff yang tidak ditugaskan tidak dapat mengunggah laporan atau mengakses detail proyek.
15. Reminder dan eskalasi hanya dikirim sesuai kondisi deadline.

## 12. Status implementasi dan gap yang diketahui

Bagian ini memisahkan implementasi yang ditemukan dalam source code dari target kebutuhan pada bagian sebelumnya.

### Sudah tersedia pada source code

- Laravel 12, authentication, middleware role, dan master data customer/end user/staff.
- Inventori `test_equipments` dengan kolom `unit_count`.
- Model Project dan relasi ke customer, end user, PIC, Staff, alat uji, Final Report, dan quotation.
- Modul quotation dengan status enum, versioning snapshot, verifikasi tiga pihak, log, penomoran, approval/rejection, dan PDF.
- Service konversi quotation menjadi project.
- Upload, download, dan review Final Report.
- Dashboard ringkasan proyek, tugas Staff, dan laporan terlambat.
- Scheduler pengingat H-3/H-1/H0 untuk deadline laporan dan eskalasi keterlambatan.

### Gap implementasi yang harus ditangani

1. **Penyelesaian proyek:** `ProjectController::reviewFinalReport()` saat ini hanya memperbarui status Final Report. Belum otomatis mengubah proyek menjadi `Completed` dan melepas alokasi alat. Target terbaru mengharuskan proses otomatis tersebut.
2. **Kuantitas alokasi alat:** `project_test_equipment` saat ini belum memiliki kolom kuantitas. Snapshot quotation menyimpan `equipment_ids`, bukan pasangan ID dan kuantitas. Kapasitas parsial belum dapat dihitung secara akurat.
3. **Pemeriksaan ketersediaan alat:** `QuotationWorkflow` dan `ProjectConversionService` saat ini memperlakukan status alat secara global dan memeriksa konflik per ID alat. Ini belum mendukung alokasi sebagian dari `unit_count`.
4. **Status inventori:** konversi saat ini mengubah status satu record alat menjadi `Sedang Dipinjam`. Status global ini perlu diselaraskan dengan kapasitas tersisa agar unit yang masih tersedia tetap dapat dialokasikan.
5. **Race condition inventori:** proses alokasi harus mengunci resource inventori/alokasi yang relevan; pemeriksaan status tanpa locking dapat menyebabkan overbooking pada request bersamaan.
6. **Idempotency konversi:** `ProjectConversionService` memeriksa status `DEAL` sebelum cabang `CONVERTED`; akibatnya cabang untuk mengembalikan project existing tidak tercapai.
7. **Final Report:** implementasi upload saat ini juga menerima ZIP, sedangkan target format adalah PDF/DOC/DOCX. Pemeriksaan status proyek dan otorisasi review perlu dipastikan sesuai aturan bagian 8.
8. **Scheduler:** scheduler yang ditemukan hanya menangani reminder dan eskalasi deadline laporan. Reminder/auto-expire quotation belum ditemukan pada implementasi scheduler.
9. **Dashboard:** dashboard yang ditemukan belum mencakup seluruh pipeline quotation, nilai pipeline, win rate, dan antrean verifikasi/approval sesuai target.
10. **Dokumentasi dan distribusi:** arsip project yang dianalisis memuat `.env`, database SQLite, `vendor`, serta file/artefak runtime. Pastikan semua itu dikeluarkan dari paket distribusi dan jangan membagikan rahasia environment.

## 13. Asumsi dan keputusan bisnis yang telah dikonfirmasi

- Verifikasi pembayaran dilakukan Finance pada tahap quotation dan merujuk pada bukti pembayaran klien (misalnya DP/pelunasan) yang dicatat Finance.
- `min_margin_percent` default 10 merupakan nilai konfigurasi yang dapat disesuaikan.
- Review Final Report dilakukan Supervisor.
- Jika Final Report disetujui, proyek otomatis menjadi `Completed`.
- Jika Final Report ditolak, proyek tetap `On Progress` sampai laporan revisi disetujui.
- Satu master alat dengan `unit_count` lebih dari satu boleh digunakan oleh beberapa proyek sekaligus selama total unit yang dialokasikan pada jadwal overlap masih tersedia.
- Jika seluruh unit sudah teralokasi pada jadwal tersebut, permintaan alokasi tambahan harus ditolak.
- Dokumentasi ini diperbarui berdasarkan source code dalam arsip project dan keputusan bisnis yang telah dikonfirmasi; gap implementasi dicatat secara eksplisit, bukan diasumsikan sudah selesai.
