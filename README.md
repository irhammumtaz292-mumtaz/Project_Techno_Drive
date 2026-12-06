# TechnoDrives — Sistem Informasi Manajemen Operasional Proyek

![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-%5E8.2-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.8-7952B3?style=flat&logo=bootstrap&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)

Aplikasi web internal **PT. Technodrives** untuk mengelola penawaran harga (Quotation), konversi proyek, penugasan tim lapangan, pelaporan hasil kerja (Final Report), serta pengarsipan dokumen PO dan BAST.

---

## Tentang Proyek

Sebelumnya, pencatatan nomor surat penawaran, jadwal kontrak tim, dan arsip dokumen operasional dilakukan secara terpisah melalui spreadsheet dan file lokal, sehingga rawan terjadi duplikasi nomor surat, bentrok penugasan teknisi, serta keterlambatan pemantauan tenggat laporan.

Sistem ini menyatukan alur kerja tersebut ke dalam satu platform berbasis hak akses (**Supervisor**, **Director**, dan **Staff**) mulai dari pembuatan Quotation hingga serah terima proyek.

---

## Fitur Utama

- **Autentikasi Google OAuth:** Login menggunakan akun Google resmi yang telah didaftarkan oleh Supervisor di menu Data User, lengkap dengan pengikatan `google_id` dan pengecekan email terverifikasi.
- **Manajemen Quotation & Cetak PDF Resmi:**
  - Generator nomor surat otomatis dengan format `[PERIHAL]/[COMPANY]/[INITIAL]/[YYMM]-[NO]` (`QTD`, `LTD`, `BATD`).
  - Input item biaya dari Master Services, perhitungan PPN 11% (`Exclude` / `Include`), serta riwayat revisi versi.
  - Ekspor PDF resmi ber-kop surat PT. Technodrives menggunakan DomPDF.
- **Konversi Proyek & Validasi Kontrak Staff:**
  - Konversi Quotation ke Proyek (`PRJ-[YYMM][NO]`) dengan pengisian jadwal mulai, selesai, jatuh tempo kontrak, deadline laporan, PIC, dan Staff.
  - Proteksi otomatis: Staff yang masih memiliki kontrak proyek aktif pada rentang tanggal bertumpukan tidak dapat ditugaskan ke proyek baru.
  - Pembatasan visibilitas finansial: nominal nilai pekerjaan disembunyikan dari role `Staff`.
- **Final Report & Validasi Selesai:**
  - Staff yang ditugaskan dapat mengunggah satu atau beberapa file laporan sekaligus (PDF, DOC/DOCX, ZIP) dengan nama file asli.
  - Supervisor melakukan review (`Approved` / `Rejected`) dan proyek tidak dapat divalidasi selesai sebelum minimal satu laporan valid diunggah.
- **Arsip PO & BAST:**
  - Unggah dokumen PO dan BAST (PDF, DOC/DOCX, XLS/XLSX) yang terhubung ke Quotation dengan pengambilan otomatis nama Customer dan Nama Project.
  - Pratinjau dokumen langsung di tab baru melalui browser (`View`).
- **Beranda & Pengingat Deadline:**
  - Kartu metrik tersinkron per role (`Total Proyek Aktif`, `Proyek Berhasil`, `Pending Laporan / Status Deadline Laporan`) dan scheduler pengingat/eskalasi tenggat laporan harian.

---

## Teknologi yang Digunakan (Tech Stack)

- **Backend:** PHP `^8.2`, Laravel Framework `^12.0`
- **Database:** MySQL
- **Frontend:** Blade Templates, Bootstrap `5.3.8`, Bootstrap Icons `1.13.1`, Vite `^7.0.7`, Tailwind CSS `^4.0.0`
- **Package Utama:**
  - `laravel/socialite` (`^5.33`) — Autentikasi Google OAuth
  - `barryvdh/laravel-dompdf` (`^3.1`) — Generasi dokumen PDF Quotation

---

## Struktur Direktori Penting

```text
app/
├── Enums/QuotationStatus.php           # Definisi status quotation
├── Http/
│   ├── Controllers/
│   │   ├── Auth/GoogleAuthController.php
│   │   ├── ArchiveController.php       # Arsip PO & BAST
│   │   ├── DashboardController.php     # Statistik beranda per role
│   │   ├── ProjectController.php       # Kelola proyek & final report
│   │   ├── ProjectTitleController.php  # Master Data Services
│   │   ├── QuotationController.php     # Quotation, PDF, & konversi proyek
│   │   └── StaffController.php         # Manajemen Data User
│   ├── Middleware/RoleMiddleware.php   # Kontrol akses berbasis role
│   └── Requests/SaveQuotationRequest.php
├── Models/                             # Quotation, Project, DocumentArchive, FinalReport, User, dll.
└── Services/                           # QuotationWorkflow, QuotationNumberService, ProjectConversionService
resources/views/                        # Template Blade (archives, auth, dashboard, projects, project-titles, quotations, staffs)
routes/
├── web.php                             # Route aplikasi web
└── console.php                         # Scheduler pengingat & eskalasi deadline
```

---

## Panduan Instalasi & Konfigurasi Lokal

### Prasyarat (Prerequisites)
- PHP `>= 8.2`
- Composer
- Node.js & npm
- MySQL

### Langkah Instalasi

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone <url-repository>
   cd Project_Techno_Drive
   ```

2. **Instal dependensi PHP dan JavaScript**
   ```bash
   composer install
   npm install
   ```
   *(Di PowerShell Windows, gunakan `npm.cmd install` jika skrip `.ps1` diblokir oleh Execution Policy.)*

3. **Salin dan sesuaikan file environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Atur koneksi database MySQL dan kredensial Google OAuth di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=project_techno_drive
   DB_USERNAME=root
   DB_PASSWORD=

   GOOGLE_CLIENT_ID=your-google-client-id
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
   ```

4. **Jalankan migrasi & seeder database**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. **Build aset frontend & jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Aplikasi dapat diakses melalui `http://127.0.0.1:8000`.

---

## Contoh Alur Penggunaan / Endpoint Utama

| Fitur | Method & Path | Hak Akses |
|---|---|---|
| Login Google OAuth | `GET /auth/google` → `GET /auth/google/callback` | Publik (Guest) |
| Beranda | `GET /dashboard` | Supervisor, Director, Staff |
| Daftar & Detail Quotation | `GET /quotations`, `GET /quotations/{quotation}` | Supervisor, Director |
| Buat, Revisi & Cetak PDF Quotation | `POST /quotations`, `PUT /quotations/{quotation}`, `GET /quotations/{quotation}/pdf` | Supervisor (PDF: Supervisor & Director) |
| Konversi ke Proyek | `POST /quotations/{quotation}/convert` | Supervisor |
| Daftar & Detail Proyek | `GET /projects`, `GET /projects/{project}` | Semua Role (Staff hanya proyek tugasnya) |
| Unggah Final Report | `POST /projects/{project}/final-reports` | Staff Ditugaskan |
| Review & Validasi Selesai Proyek | `POST /projects/{project}/final-reports/{finalReport}/review`, `POST /projects/{project}/complete` | Supervisor (Complete: Supervisor & Director) |
| Arsip PO & BAST | `GET /arsip/po`, `GET /arsip/bast`, `GET /arsip/{type}/{archive}` | Supervisor, Director (Upload: Supervisor) |
| Master Services & Data User | `GET /project-titles`, `GET /staffs` | Supervisor |

---

## Panduan Kontribusi & Lisensi

### Kontribusi
1. Buat branch baru dari branch utama (`git checkout -b fitur/nama-fitur`).
2. Lakukan perubahan dengan menjaga konsistensi validasi, kontrol akses role, dan migrasi database.
3. Pastikan template Blade dan build aset (`php artisan view:cache` & `npm run build`) berjalan tanpa error sebelum membuat Pull Request.

### Lisensi
Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
