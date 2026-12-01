# SIM Manajemen Proyek (TEFA & Mata Kuliah Manajemen Proyek)

Prototype Sistem Informasi Manajemen Proyek berbasis web yang mendemonstrasikan **alur end-to-end lengkap**:
**Bidding (Tender Proposal & Project Charter) → Pengerjaan (Tim & Kontrak, Jadwal, Task Kanban, Change Request Terpadu) → Penyelesaian (Serah Terima BAST, Arsip Read-Only)**.

---

## Tech Stack & Lingkungan
- **Framework**: Laravel 13 (PHP 8.3+)
- **Database**: MySQL 8.4 (Laragon Windows)
- **Frontend**: **100% React 19 + Inertia.js v3** & Tailwind CSS v4 (Vite) + Lucide Icons
- **Desain & Identitas Visual**: Mengikuti brand DISVA (Digital Innovation & Solution):
  - Primary (Navy Hero): `#151098`
  - Accent (Bright Blue Tombol/CTA): `#0554F2`
  - Brand Orange (Aksen Highlight/Pending): `#F38504`
  - Logo Blue (Heading Sekunder): `#143E77`
  - Surface: `#FFFFFF`
  - Background Halaman: `#F5F6FA`
  - Font: **Barlow** (Google Fonts)
- **Autentikasi**: Session-based auth dengan peran dinamis (`superadmin`, `po`, `pm`, `tim`, `user`).
- **Role Dinamis Berbasis Siklus Proyek**: Pengguna yang mendaftar berstatus `user`, otomatis naik menjadi `pm` saat dipilih sebagai pemenang tender atau `tim` saat menyetujui kontrak kerja tim, dan otomatis kembali menjadi `user` setelah proyek selesai (BAST disahkan).

---

## Struktur Halaman Frontend (React + Inertia.js)
Seluruh halaman aplikasi telah dimigrasikan ke React (`resources/js/Pages`):
- `Landing.jsx` — Halaman awal & ringkasan alur SIM Proyek
- `Auth/Login.jsx`, `Auth/Register.jsx` — Autentikasi & registrasi akun pengguna
- `Dashboards/{Superadmin,Po,Pm,Tim,User}.jsx` — Dashboard khusus masing-masing peran (menampilkan proyek aktif, undangan tim, dan daftar tugas lengkap dengan tenggat & waktu selesai)
- `Projects/{Index,Create,Edit,Show}.jsx` — Katalog proyek, pembuatan/pengeditan tender, serta hub detail proyek (tab ringkasan & bidding, hub dokumen accordion, change request terpadu, dan diskusi)
- `Schedules/Index.jsx` — Papan Kanban drag-and-drop dan **Struktur Rincian Jadwal (WBS Milestone & Task)**
- `Team/Invite.jsx` — Pengelolaan & pengundangan anggota tim beserta unggah kontrak kerja
- `Templates/Index.jsx` — Pengelolaan & unduhan template dokumen resmi
- `Notifications/Index.jsx`, `Users/Index.jsx`, `AuditLogs/Index.jsx` — Pusat notifikasi in-app, manajemen pengguna/peran, dan catatan audit aktivitas sistem

---

## Panduan Setup & Menjalankan di Laragon (Windows)

1. **Pastikan Laragon Aktif**
   - Buka aplikasi Laragon, klik **Start All** (Apache & MySQL aktif).
   - Pastikan database `sim_proyek` sudah tersedia di MySQL (port 3306, user `root`, password kosong).

2. **Masuk ke Direktori Proyek**
   ```bash
   cd "c:\Documents\DISVA\SIM Manajemen Proyek\sim-proyek"
   ```

3. **Install Dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

4. **Konfigurasi Environment (`.env`)**
   Salin `.env.example` ke `.env` (jika belum ada) dan sesuaikan konfigurasi database:
   ```ini
   APP_NAME="SIM Manajemen Proyek"
   APP_ENV=local
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sim_proyek
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Generate Key & Hubungkan Storage**
   ```bash
   php artisan key:generate
   php artisan storage:link
   ```

6. **Build Asset Frontend (React + Tailwind via Vite)**
   ```bash
   npm run build
   ```
   *(Untuk mode pengembangan dengan Hot Module Replacement, jalankan `npm run dev` pada terminal terpisah.)*

7. **Migrasi Database & Seeder Awal**
   ```bash
   php artisan migrate:fresh --seed
   ```
   *(Opsional) Jika ingin mengisi template dokumen bawaan (`Proposal`, `Project Charter`, `Kontrak`, `BAST`), jalankan `php artisan db:seed --class=DocumentTemplateSeeder`.*

8. **Jalankan Web Server**
   ```bash
   php artisan serve
   ```
   Buka browser di: [http://localhost:8000](http://localhost:8000)

9. **Menjalankan Automated Test**
   ```bash
   php artisan test
   ```
   *(Saat ini tersedia 64 feature/unit tests PHPUnit yang mencakup seluruh alur bidding, manajemen tim, jadwal, change request, BAST, dan otorisasi peran.)*

---

## Akun Awal (Seeder)

Seeder bawaan hanya membuat satu akun **Super Admin** agar pengujian skenario nyata dimulai dari kondisi database yang bersih:

| Peran | Nama Akun | Email | Password | Fungsi Utama |
|---|---|---|---|---|
| **Super Admin** | Super Admin | `superadmin@demo.com` | `password` | Kelola akun pengguna & peran (PO/User), template dokumen, pantau audit log & semua proyek |

Akun **Product Owner (PO)** dapat dibuat oleh Super Admin melalui menu **Kelola Pengguna**, sedangkan user dapat mendaftar melalui halaman **Register** atau dibuatkan melalui Super Admin.

---

## Kebijakan Penanganan Dokumen
- **TIDAK ADA EDITOR DI DALAM SISTEM**: Sistem tidak menyediakan editor in-app, WYSIWYG, atau tanda tangan digital.
- Seluruh dokumen (Proposal, Charter, Kontrak Kerja, BAST) disusun oleh pengguna di luar sistem (Word/Google Docs/LibreOffice).
- Sistem menyediakan:
  - Download template resmi (`.docx`) dari menu Template Dokumen.
  - Upload file hasil (`.pdf`/`.docx`) sebagai bahan pengajuan.
  - Setiap upload ulang otomatis tersimpan sebagai **versi baru** (v1, v2, dst) tanpa menimpa versi sebelumnya melalui tabel polimorfik `document_versions`.
  - Workflow persetujuan generik polimorfik (`approvals`: *Draft → Submitted → Revision → Approved / Rejected*) yang mencatat aktor, waktu, catatan review, dan status per `document_type`.

---

## Alur End-to-End yang Sudah Selesai Diimplementasikan

### FASE 1: Bidding & Seleksi PM
1. **PO Membuat Proyek & Mengatur Template Proposal**: PO mengisi judul, deskripsi, requirements, target selesai proyek, batas waktu tender, serta dapat memilih atau mengunggah file template proposal khusus proyek. Proyek dapat disimpan sebagai **Draft** atau langsung dibuka sebagai **Open Bidding**.
2. **PO Membuka Bidding**: Proyek berpindah ke status `open_bidding` dan notifikasi in-app terkirim ke calon PM.
3. **Calon PM Mengajukan Proposal & Project Charter**: Pengaju mengunduh template proposal & charter, mengisi tawaran anggaran, estimasi durasi, **jumlah anggota tim yang akan dibawa** (di luar PM sendiri), rancangan milestone, serta **wajib mengunggah berkas Proposal dan Project Charter** sekaligus.
4. **Kerahasiaan Proposal & Pembatasan Akses**: Proposal bersifat privat antara pengaju dan PO/Super Admin. User yang tidak terlibat (termasuk user yang baru diundang namun belum menyetujui kontrak, atau pengaju proposal yang tidak terpilih) tidak dapat mengakses tab internal, jadwal/Kanban, diskusi, maupun berkas internal proyek.
5. **PO Memilih Pemenang**: PO mengklik tombol *"Tetapkan Sebagai PM"*. Status proyek langsung beralih menjadi `on_going`, tawaran anggaran/durasi serta rancangan milestone diadopsi sebagai **Baseline V1**, Proposal & Project Charter pemenang otomatis berstatus **Approved**, dan kotak **Keputusan Tender** menampilkan status yang sesuai bagi pemenang maupun kandidat yang tidak terpilih.

### FASE 2: Pengerjaan Proyek
6. **PM Mengundang Tim & Kontrak Kerja (Sesuai Kuota)**: PM mengundang user berstatus tersedia dengan melampirkan berkas kontrak kerja (`.pdf`/`.docx`), dibatasi maksimal sesuai `team_size` proposal pemenang (dilengkapi penguncian transaksi untuk mencegah race condition). Tahap rekrutmen tim tetap aktif sampai seluruh kuota anggota tim menyetujui kontrak (`accepted`).
7. **Tim Menerima / Menolak Undangan**: Calon anggota tim meninjau kontrak kerja melalui halaman undangan dari dashboard/notifikasi, lalu menerima atau menolak undangan. Jika menerima, peran user otomatis naik menjadi `tim`.
8. **Manajemen Jadwal Interaktif (Kanban Drag & Drop & WBS)**:
   - PM menyusun dan mengelola milestone serta task (beserta assignee, dependensi, dan bukti progres) melalui antarmuka React + Inertia.js dengan drag-and-drop papan Kanban serta modal tambah/ubah/detail yang responsif.
   - Urutan milestone pada **Struktur Rincian Jadwal (WBS)** otomatis mengikuti tanggal mulai pengerjaan (`start_date`), dapat diurutkan ulang lewat drag-and-drop maupun tombol *Urutkan Sesuai Tanggal*, serta bisa **di-minimize / expand** per milestone (atau sekaligus via *Minimize Semua / Buka Semua*) dengan ringkasan progres dan jumlah task selesai.
   - Task yang akan dipindahkan atau ditandai selesai (`Done`) **wajib melampirkan bukti pengerjaan** terlebih dahulu, dan sistem otomatis mencatat serta menampilkan **waktu penyelesaian task (`completed_at`)** pada kartu Kanban, daftar WBS, modal detail task, dan dashboard anggota tim.
   - Milestone dan task dapat diubah atau dihapus langsung selama masih dalam batas durasi & target selesai proyek tanpa penguncian edit baseline.
9. **Hak Akses Khusus PO (READ-ONLY)**: PO memiliki akses pantau menyeluruh terhadap jadwal dan task, namun dibatasi (`HTTP 403`) jika mencoba mengubah task/milestone.
10. **Kalkulasi Kemajuan Otomatis**: Progres task selesai otomatis mengkalkulasi persentase kemajuan milestone dan total proyek.
11. **Permohonan Perubahan Terpadu & Riwayat Baseline (Change Request)**: Jika membutuhkan perpanjangan/penyesuaian durasi total proyek, target selesai, perubahan jadwal milestone melewati batas awal, atau perubahan anggaran, PM mengajukan Change Request (CR) terpadu ke PO dengan form alasan & rincian perubahan yang ringkas serta **wajib melampirkan dokumen pendukung** (baik untuk CR jadwal maupun CR anggaran). Sebelum CR diajukan, sistem otomatis menyimpan **Snapshot Pra-CR**, dan saat disetujui PO, snapshot baru dipromosikan sebagai baseline aktif dengan seluruh riwayat baseline terdahulu tetap tersimpan.

### FASE 3: Penyelesaian & Serah Terima
12. **Syarat Pengajuan BAST (100% Tuntas)**: Form pengajuan BAST terkunci sampai seluruh progres task mencapai **100%**.
13. **PM Mengajukan Serah Terima (BAST)**: PM mengunduh template BAST dan mengunggah dokumen BAST bertandatangan. Status proyek beralih ke `handover` tanpa mengubah status persetujuan Project Charter.
14. **PO Menyetujui BAST & Arsip Read-Only**: PO menyetujui BAST sehingga proyek resmi berstatus `selesai` (arsip read-only), dan peran PM serta seluruh anggota tim yang tidak terikat proyek aktif lain otomatis kembali menjadi `user`.

### Fitur Pendukung yang Telah Berjalan:
- **Dashboard Spesifik Peran & Filter Proyek Aktif**: Tampilan relevan untuk Superadmin, PO, PM, Anggota Tim, dan User; dashboard aktif & daftar proposal hanya menampilkan proyek berjalan tanpa mencampur arsip selesai.
- **Hub Dokumen Accordion Otomatis**: Kartu fase dokumen (*Proposal*, *Project Charter*, *Kontrak Tim*, *BAST*) terbuka otomatis sesuai fase proyek yang sedang berjalan.
- **In-App Notifications**: Kotak masuk notifikasi dengan fitur tandai dibaca, hapus satuan, dan bersihkan semua.
- **Audit Log**: Pencatatan aktivitas pengguna penting (login, upload dokumen, perubahan data, approval) beserta IP address dan user agent.
- **Forum Diskusi & Lampiran**: Kolom catatan internal proyek (khusus pihak yang terlibat) dan upload dokumen pendukung.

---

## Daftar Fitur yang Belum Dikerjakan / Pengembangan Lanjutan
Sesuai batasan ruang lingkup prototype pada sesi ini, beberapa fitur berikut berada di luar cakupan saat ini:
1. **Pembayaran & Termin Anggaran**: Sistem hanya mencatat alokasi budget dan riwayat perubahan dana; mekanisme invoice/termin pembayaran riil dilakukan di luar sistem.
2. **Multi-PM Per Proyek**: Arsitektur saat ini dirancang untuk 1 PM ketua tim per proyek.
3. **Email Notification**: Notifikasi menggunakan sistem internal tabel `notifications` (in-app inbox); integrasi SMTP email dilewati sesuai batasan scope.
