# UrbanCare — Platform Pelaporan dan Monitoring Fasilitas Kota

**Kelompok B-C — SI-48-05** • Mata Kuliah Proyek Perangkat Lunak (PPL)

UrbanCare adalah aplikasi web berbasis **Laravel 12** (*Three-Tier Monolithic MVC + Service Layer*) untuk melaporkan, mengelola, dan memantau permasalahan fasilitas kota—seperti jalan rusak, lampu penerangan mati, trotoar, drainase, halte, dan taman. Platform ini memusatkan alur pelaporan masyarakat, verifikasi admin, penugasan petugas lapangan, pemantauan progres penyelesaian dengan bukti foto, hingga evaluasi warga dalam satu sistem terpadu guna mendukung **SDG 11 (*Sustainable Cities and Communities*)**.

🌐 **Aplikasi online:** [https://urbancare.my.id](https://urbancare.my.id)

UrbanCare melayani tiga peran (*role*) pengguna utama:

| Role | Hak Akses & Peran Utama |
| :--- | :--- |
| **Warga** (`warga`) | Registrasi & login, beranda layanan, membuat & mengelola laporan kerusakan, melacak 6 status laporan, menerima notifikasi, memberi ulasan penanganan selesai, mengirim aspirasi & saran, menggunakan chat bantuan, serta membaca konten edukasi kota. |
| **Admin** (`admin`) | Mengelola data master (wilayah, kategori masalah, prioritas, fasilitas kota, unit penanganan, inventaris material) & akun petugas lapangan, memverifikasi laporan (terima/tolak), menugaskan petugas, memantau dashboard statistik & riwayat aktivitas sistem, merekap & mengekspor laporan ke CSV, mengelola program pemeliharaan kota, menanggapi aspirasi & chat bantuan, serta mengelola konten edukasi kota. |
| **Petugas** (`petugas`) | Melihat dashboard daftar tugas aktif, mencatat hasil inspeksi kondisi fasilitas kota, mengatur jadwal penanganan laporan, serta memperbarui progres (*Diproses*) dan menyelesaikan penanganan (*Selesai*) disertai foto bukti lapangan. |

---

## 👥 Tim Pengembang (Kelompok B-C — SI-48-05)

Setiap anggota memiliki alokasi resmi **3–4 Product Backlog Item (PBI)** serta tanggung jawab **pengujian silang (*Cross-Testing UAT*) terhadap 3 PBI milik anggota lain**:

| NIM | Nama Lengkap | Alokasi PBI Pengembangan | Alokasi Cross-Testing UAT (3 Skenario) |
| :--- | :--- | :--- | :--- |
| `102022400006` | **Fie Amrina Salsabila** | `PBI-04` (`SCRUM-10`), `PBI-06` (`SCRUM-9`), `PBI-11` (`SCRUM-15`) | Menguji `PBI-02`, `PBI-07`, `PBI-12` (karya Rafli) |
| `102022400025` | **Muhammad Rafli Al Faruqi** | `PBI-02` (`SCRUM-6`), `PBI-07` (`SCRUM-11`), `PBI-12` (`SCRUM-17`) | Menguji `PBI-05`, `PBI-08`, `PBI-13` (karya Farhan) |
| `102022400069` | **Siti Fadhilah Nur Nisrina** | `PBI-01` (`SCRUM-5`), `PBI-10` (`SCRUM-14`), `PBI-15` (`SCRUM-20`), `PBI-16` (`SCRUM-24`) | Menguji `PBI-04`, `PBI-06`, `PBI-11` (karya Fie) |
| `102022400272` | **Lutfi Ardhya Tri Kusumawardhani** | `PBI-03` (`SCRUM-7`), `PBI-09` (`SCRUM-13`), `PBI-14` (`SCRUM-19`) | Menguji `PBI-01`, `PBI-10`, `PBI-15` (karya Siti) |
| `102022430002` | **Farhan Zulfadhli** | `PBI-05` (`SCRUM-16`), `PBI-08` (`SCRUM-12`), `PBI-13` (`SCRUM-18`) | Menguji `PBI-03`, `PBI-09`, `PBI-14` (karya Lutfi) |

### Daftar Product Backlog & Sprint Jira (`UrbanCare Kelompok B-C`)

**Status implementasi:** kode fitur `PBI-01` s.d. `PBI-16` sudah tersedia. `PBI-17` (pelaksanaan & dokumentasi Cross-UAT) dikerjakan bersama oleh tim.

| Sprint Jira | Jira Key | PBI | Kebutuhan | Fitur / Pekerjaan | PIC |
| :--- | :---: | :---: | :--- | :--- | :--- |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-5` | PBI-01 | `KP-01`–`KP-03` | Registrasi, Login, dan Beranda Warga | Siti |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-6` | PBI-02 | `KF-04`, `KF-05` | Pengelolaan Wilayah dan Kategori Masalah | Rafli |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-7` | PBI-03 | `KF-06`, `KF-08` | Pengelolaan Prioritas dan Fasilitas Kota | Lutfi |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-10` | PBI-04 | `KF-01` | Pembuatan dan Pengelolaan Laporan Warga | Fie |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-16` | PBI-05 | `KF-09`, `KF-15` | Pengelolaan Unit Penanganan dan Inventaris Material | Farhan |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-9` | PBI-06 | `KP-06` | Pengelolaan Verifikasi Laporan oleh Admin | Fie |
| **SCRUM Sprint 1**<br>*(9 Nov – 22 Nov)* | `SCRUM-11` | PBI-07 | `KP-07`, `KP-05` | Pengelolaan Penugasan Petugas serta Dashboard Petugas | Rafli |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-12` | PBI-08 | `KF-07`, `KF-10` | Pengelolaan Inspeksi Fasilitas Kota dan Jadwal Penanganan | Farhan |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-13` | PBI-09 | `KF-11` | Pengelolaan Pembaruan Progres dan Hasil Penanganan beserta Foto Bukti | Lutfi |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-14` | PBI-10 | `KF-12`, `KP-04` | Pengelolaan Program Pemeliharaan Kota serta Dashboard Admin | Siti |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-15` | PBI-11 | `KF-02`, `KF-03` | Pengelolaan Ulasan Penanganan serta Aspirasi dan Saran | Fie |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-17` | PBI-12 | `KP-08` | Pelacakan Status dan Perkembangan Laporan oleh Warga | Rafli |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-18` | PBI-13 | `KP-09` | Notifikasi Perubahan Status Laporan dan Penugasan | Farhan |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-19` | PBI-14 | `KP-10` | Pencatatan dan Tampilan Riwayat Aktivitas Sistem | Lutfi |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-20` | PBI-15 | `KF-13`, `KF-14` | Pengelolaan Chat Bantuan Admin dan Pengelolaan Konten Edukasi Kota | Siti |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-24` | PBI-16 | `KP-11` | Laporan dan Ekspor Rekap ke CSV oleh Admin | Siti |
| **SCRUM Sprint 2**<br>*(3 Dec – 15 Dec)* | `SCRUM-25` | PBI-17 | Cross-UAT | Pelaksanaan dan Dokumentasi Hasil User Acceptance Testing (UAT) Manual & Otomatis | Tim |

---

## ✨ Fitur Utama

- **Autentikasi & Otorisasi Berbasis Role (`KP-01`–`KP-03`):** Registrasi warga, login/logout, dan pembatasan hak akses rute menggunakan `RoleMiddleware` (`warga`, `admin`, `petugas`).
- **Manajemen Data Master (`KF-04`–`KF-06`, `KF-08`, `KF-09`, `KF-15`):** Pengelolaan kecamatan, kelurahan berjenjang, kategori masalah, prioritas, fasilitas kota, unit penanganan, dan inventaris material (dengan filter status stok).
- **Manajemen Akun Petugas:** Admin menambah, mencari, mengubah, dan menghapus akun petugas lapangan. Petugas yang sudah memiliki laporan, jadwal, inspeksi, progres, atau riwayat tidak dapat dihapus agar catatan penanganan tetap utuh.
- **Pelaporan Kerusakan Fasilitas (`KF-01`):** Warga mengirim laporan terstruktur bernomor tiket (`URB-YYYY-NNNN`) lengkap dengan judul, kategori, wilayah, lokasi, deskripsi, dan 1–3 foto kerusakan.
- **Verifikasi & Penugasan (`KP-05`–`KP-07`):** Admin menyetujui laporan (menetapkan kategori, prioritas, & unit) atau menolaknya disertai alasan, lalu menugaskan Petugas yang memantaunya lewat dashboard tugas.
- **Inspeksi, Jadwal, & Bukti Penanganan (`KF-07`, `KF-10`, `KF-11`):** Petugas mencatat inspeksi fasilitas, menyusun jadwal penanganan, memperbarui progres (*Diproses*), dan menyelesaikan tugas (*Selesai*) dengan unggahan foto bukti wajib.
- **Dashboard Admin & Program Pemeliharaan (`KP-04`, `KF-12`):** Statistik laporan per status dan kategori, daftar laporan terbaru, serta pengelolaan program pemeliharaan fasilitas kota.
- **Rekap & Ekspor Laporan (`KP-11`):** Admin menyaring seluruh laporan berdasarkan periode, status, kategori, wilayah, atau kata kunci, lalu mengekspor hasilnya ke CSV (UTF-8). Isian yang menyerupai rumus dinetralkan agar aman dibuka di aplikasi spreadsheet.
- **Pelacakan, Ulasan, & Aspirasi Warga (`KP-08`, `KF-02`, `KF-03`):** Pelacakan nomor tiket tanpa login (alamat persis dan nama petugas hanya tampil untuk pelapor, admin, dan petugas yang ditugaskan), pemberian rating/ulasan pada laporan *Selesai*, serta pengiriman aspirasi & saran yang dapat ditanggapi Admin.
- **Notifikasi & Riwayat Aktivitas Sistem (`KP-09`, `KP-10`):** Pemberitahuan otomatis pada setiap transisi status laporan/penugasan beserta log audit riwayat aktivitas secara kronologis.
- **Chat Bantuan & Konten Edukasi Kota (`KF-13`, `KF-14`):** Ruang percakapan bantuan Warga–Admin serta publikasi artikel edukasi pemeliharaan fasilitas kota.

### Alur Status Laporan

```text
Menunggu Verifikasi ──(Admin menolak + alasan)──► Ditolak
        │
        │ (Admin menerima + kategori, prioritas, & unit)
        ▼
  Diverifikasi ──(tugaskan petugas)──► Ditugaskan ──(catat progres)──► Diproses ──(hasil + foto bukti)──► Selesai
```

---

## 🛠️ Teknologi (`KT-01` – `KT-08`)

| Kategori | Teknologi |
| :--- | :--- |
| **Backend** | Laravel 12, PHP 8.2+ (MVC + Domain Service Layer, Eloquent ORM) |
| **Frontend** | Laravel Blade, Tailwind CSS 4, komponen Blade bersama (`resources/views/components`) |
| **Asset Bundler** | Vite |
| **Database** | MySQL (XAMPP) |
| **Automated Testing** | PHPUnit (Unit Testing & Feature Testing) + Laravel Dusk (`artisan dusk` Browser Testing) |
| **Version Control** | Git & GitHub ([URBANCARE-SI4805/Urbancare](https://github.com/URBANCARE-SI4805/Urbancare)) |
| **Manajemen Proyek & Desain** | Jira Software (`UrbanCare Kelompok B-C` dengan Jira Automation & Role Management) & Figma |

---

## 🚀 Instalasi & Menjalankan Lokal

### Prasyarat
- PHP 8.2+ dan Composer
- Node.js dan npm
- MySQL (misalnya melalui XAMPP)
- Google Chrome (untuk pengujian otomatis E2E Laravel Dusk)

### Langkah Instalasi

```bash
# 1. Clone repository
git clone https://github.com/URBANCARE-SI4805/Urbancare.git
cd Urbancare

# 2. Install dependency PHP & Frontend
composer install
npm install

# 3. Siapkan environment
cp .env.example .env
php artisan key:generate
```

Buat database MySQL kosong (misalnya `urbancarev1`), lalu sesuaikan `APP_URL` dan koneksi database pada file `.env`:

```env
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=urbancarev1
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. Jalankan migrasi dan seeder data awal
php artisan migrate --seed

# 5. Hubungkan folder storage publik untuk foto laporan & bukti penanganan
php artisan storage:link

# 6. Build aset Tailwind/Vite dan jalankan server aplikasi
npm run build
php artisan serve
```

Aplikasi dapat diakses melalui **http://127.0.0.1:8000** (gunakan `npm run dev` pada terminal terpisah saat pengembangan antarmuka).

### Konfigurasi Production

Pada server publik, setel `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL=https://urbancare.my.id`. Middleware `PaksaHttps` mengalihkan pengunjung HTTP ke HTTPS berdasarkan header `CF-Visitor` dari Cloudflare, dan hanya aktif saat `APP_ENV=production`.

### Akun Demo Default (Hasil `db:seed`)

> Akun berikut hanya untuk lingkungan lokal. Ganti kata sandinya jika seeder dijalankan di server publik.

| Role | Nama | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | Admin UrbanCare | `admin@urbancare.test` | `password` |
| **Petugas** | Andi Setiawan | `petugas@urbancare.test` | `password` |
| **Petugas** | Rudi Hartono | `petugas2@urbancare.test` | `password` |
| **Warga** | Budi Santoso | `warga@urbancare.test` | `password` |
| **Warga** | Sari Wulandari | `warga2@urbancare.test` | `password` |

---

## 🧪 Pengujian (Unit Testing, Feature Testing, Dusk & Cross-UAT)

UrbanCare menerapkan pengujian berlapis otomatis dan manual silang (*cross-testing*) antaranggota tim:

```bash
# Jalankan seluruh pengujian PHPUnit (Unit + Feature)
php artisan test

# Jalankan khusus Unit Testing (tests/Unit)
php artisan test --testsuite=Unit

# Jalankan khusus Feature Testing (tests/Feature)
php artisan test --testsuite=Feature

# Jalankan satu class test tertentu
php artisan test --filter=InspeksiFasilitasTest

# Jalankan pengujian E2E Browser otomatis menggunakan Laravel Dusk (pastikan MySQL aktif)
php artisan dusk

# Bersihkan cache konfigurasi, route, dan view bila diperlukan
php artisan optimize:clear
```

> **Catatan:** PHPUnit memakai SQLite `:memory:` sehingga tidak menyentuh database lokal. Dusk memakai database MySQL yang sama dengan aplikasi; data ujinya dihapus kembali setelah setiap tes, jadi jalankan hanya pada database pengembangan. Jalankan `npm run build` sebelum Dusk jika tampilan berubah.

---

## 🤝 Alur Kontribusi & Tata Kelola Proyek

1. **Branch Pribadi:** Seluruh pengembangan dikerjakan pada branch masing-masing anggota (dilarang commit langsung ke `main`).
2. **Commit Bertahap & Jira Key:** Pecah perubahan secara *atomic* (target **20–25 commit bermakna per kontributor**) dan wajib awali setiap pesan commit serta judul Pull Request dengan Jira Issue Key (contoh: `SCRUM-19 Menambahkan migrasi tabel riwayat_laporan`).
3. **Tata Kelola Jira:** Setiap PBI memiliki deskripsi terperinci, pembagian *Project Roles* terdokumentasi, aturan *Jira Automation* aktif, serta pencatatan tindak lanjut UAT pada PBI khusus (`SCRUM-25`).
4. **Code Review & Cross-Testing UAT:** Setiap Pull Request ditinjau oleh rekan tim sebelum di-merge, diikuti pengujian UAT manual & otomatis (`artisan dusk`) secara silang (3 skenario per anggota).
5. **Keamanan & Tenggat:** Jangan pernah meng-commit file `.env` atau kredensial rahasia. **Git Freeze: 20 Desember 2026.**