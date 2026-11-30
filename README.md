# SIM Manajemen Proyek (TEFA & Mata Kuliah Manajemen Proyek)

Sistem Informasi Manajemen Proyek berbasis web untuk alur **Bidding → Pengerjaan → Serah Terima**:

**Landing & Pendaftaran → Tender (proposal, charter, anggaran, dan jadwal) → Penunjukan PM → Tim, Kanban, Change Request → BAST → Arsip read-only.**

---

## Tech Stack

- **Framework**: Laravel 13 (PHP 8.3+)
- **Database**: MySQL 8 (Laragon, database `sim_proyek`). `.env.example` memakai SQLite; salinan lokal proyek ini memakai MySQL.
- **Frontend**: Blade + Tailwind CSS v4 (Vite). Tanpa React/Inertia.
- **Identitas visual DISVA** (Digital Innovation & Solution):
  - Primary (Navy Hero): `#151098`
  - Accent (Bright Blue / CTA): `#0554F2`
  - Brand Orange (highlight / pending): `#F38504`
  - Logo Blue (heading sekunder): `#143E77`
  - Surface: `#FFFFFF`
  - Background halaman: `#F5F6FA`
  - Font: **Barlow** (Google Fonts)
- **Autentikasi**: session, role tersimpan di kolom `users.role`.

---

## Menjalankan di Laragon (Windows)

1. Buka Laragon, klik **Start All** (Apache dan MySQL). Buat database `sim_proyek` (port 3306, user `root`, password kosong).

2. Masuk ke direktori proyek:

3. Pasang dependensi:

   ```bash composer install npm install```

4. Salin `.env.example` ke `.env` bila belum ada, lalu sesuaikan:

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

5. Generate key dan tautkan storage publik:

   ```bash
   php artisan key:generate
   php artisan storage:link
   ```

6. Bangun aset frontend:

   ```bash
   npm run build
   ```

   Saat mengembangkan tampilan, jalankan `npm run dev` agar Vite memuat ulang CSS.

7. Migrasi dan akun awal:

   ```bash
   php artisan migrate:fresh --seed
   ```

   Seeder hanya membuat **Super Admin**. Akun Project Owner, mahasiswa, dan data proyek dibuat lewat aplikasi.

8. Jalankan server:

   ```bash
   php artisan serve
   ```

   Buka [http://localhost:8000](http://localhost:8000). Halaman depan adalah landing publik. Login ada di `/login`, pendaftaran di `/register`.

9. Tes fitur:

   ```bash
   php artisan test
   ```

   Satu alur bisa dijalankan terpisah, misalnya `php artisan test --filter=NewBiddingFlowTest`.

---

## Akun & Peran

Password akun bawaan: `password`.

| Peran | Cara terbentuk | Yang bisa dilakukan |
|---|---|---|
| **Super Admin** | Seeder: `superadmin@demo.com` | Kelola pengguna, template dokumen, audit log, dan memantau seluruh proyek |
| **Project Owner** | Dibuat Super Admin (role permanen) | Buat draf proyek, buka/tutup bidding, nilai proposal, tetapkan pemenang, pantau kanban (read-only), setujui/tolak change request dan BAST |
| **User** | Pendaftaran publik, atau Super Admin | Melihat open bidding dan mengajukan diri sebagai PM selama belum berada di proyek aktif |
| **Project Manager** | Otomatis saat proposal pengguna menang | Rekrut tim, kelola milestone/task, ajukan perubahan jadwal atau dana, unggah BAST |
| **Anggota Tim** | Otomatis saat undangan kontrak diterima | Meninjau kontrak, memperbarui status dan progres task yang ditugaskan kepadanya |

Role **PM** dan **Anggota Tim** mengikuti siklus proyek. Super Admin dan Project Owner tidak berubah. Pengguna yang tidak lagi memimpin atau menjadi anggota proyek aktif kembali menjadi **User**.

Satu orang hanya berada di satu proyek aktif: tidak bisa mengajukan bidding baru, dan tidak muncul sebagai kandidat undangan tim, selama masih menjadi PM atau anggota tim proyek yang berjalan.

---

## Kebijakan Dokumen

Sistem tidak menyediakan editor di dalam aplikasi atau tanda tangan digital. Proposal, charter, kontrak, dan BAST disusun di luar sistem (Word, Google Docs, LibreOffice), lalu diunggah sebagai `.pdf`, `.doc`, atau `.docx` (maks. 20 MB).

- Template diunggah oleh Project Owner atau Super Admin. Menu template tidak bisa diakses User biasa.
- Setiap unggahan ulang tersimpan sebagai versi baru lewat `document_versions` (tidak menimpa versi lama).
- Persetujuan memakai alur `approvals`: *Draft → Submitted → Revision → Approved / Rejected*, beserta aktor, waktu, dan catatan.
- Proposal hanya terlihat oleh pengaju dan Project Owner pemilik proyek.

---

## Alur yang Berjalan

### Masuk

1. Tamu melihat landing page dan daftar proyek berstatus `open_bidding`. Draf dan proyek tertutup tidak tampil.
2. Pengguna baru mendaftar dan langsung masuk sebagai **User**.

### Fase 1 — Bidding

1. Project Owner membuat proyek: judul, deskripsi, kebutuhan, tanggal target selesai, dan opsional batas waktu bidding serta template proposal. Bisa disimpan sebagai `draft` atau langsung `open_bidding`. Hanya draf yang bisa diubah atau dihapus. Anggaran dan durasi proyek belum diisi di tahap ini.
2. Project Owner dapat menutup pengajuan (`closed`) tanpa memilih pemenang.
3. User yang sedang tidak berada di proyek aktif mengirim satu paket bidding:
   - file proposal (wajib) dan draf Project Charter (wajib);
   - anggaran yang ditawarkan, estimasi durasi, dan ukuran tim;
   - rancangan milestone (judul serta tanggal mulai/selesai) yang tidak boleh melewati target selesai proyek.
4. Project Owner menilai proposal (skor, catatan, atau minta revisi). Pengaju dapat mengunggah file revisi sebagai versi baru.
5. Saat pemenang dipilih, sistem sekaligus:
   - menaikkan pemenang menjadi **Project Manager** dan proyek menjadi `on_going`;
   - menyalin anggaran serta durasi dari proposal pemenang;
   - menyalin milestone ke jadwal resmi dan menyimpan **Baseline V1**;
   - menyalin charter ke proyek dan menyetujuinya;
   - menolak proposal lain dan mengirim notifikasi ke pemenang maupun peserta yang tidak terpilih.

### Fase 2 — Pengerjaan

6. PM mengundang User yang sedang tersedia dan melampirkan kontrak kerja. Calon anggota menerima atau menolak dari inbox. Penerimaan mengubah perannya menjadi **Anggota Tim**.
7. PM menyusun atau menyesuaikan milestone dan task (tanggal, penanggung jawab, dependensi), lalu dapat menyimpan baseline jadwal baru.
8. Papan Kanban memakai tiga kolom: *To Do*, *In Progress*, *Done*. Status task hanya diubah oleh penanggung jawab task (dan Super Admin). Project Owner yang mencoba mengubah task menerima HTTP 403. Progres task (persen) dan lampiran task ikut tercatat.
9. Persentase milestone dan proyek dihitung dari task yang berstatus selesai.
10. PM dapat mengajukan perubahan jadwal (alasan, jadwal lama vs baru, dampak) atau perubahan dana (nominal, tambah/kurang, alasan, lampiran nota). Jika Project Owner menyetujui perubahan dana, `budget` proyek diperbarui dan riwayat masuk ke `budget_histories`. Baseline lama tetap tersimpan.

Tombol aksi di kartu proyek mengikuti tahap yang sedang berjalan (rekrut tim, kanban, atau serah terima).

### Fase 3 — Serah terima

1. Unggah BAST ditolak selama progres task belum 100%. Setelah tuntas, PM mengunggah BAST dan status menjadi `handover`.
2. Project Owner menyetujui BAST. Status menjadi `selesai`: perubahan dikunci, proyek menjadi arsip read-only, dan peran PM serta anggota tim yang tidak lagi punya proyek aktif kembali menjadi User.

### Pendukung

- Dashboard berbeda untuk Super Admin, Project Owner, PM, Anggota Tim, dan User.
- Notifikasi di dalam aplikasi: tandai dibaca, tandai semua, hapus satu, atau bersihkan semua.
- Audit log untuk login, unggah dokumen, perubahan data, dan persetujuan (beserta IP serta user agent).
- Komentar dan lampiran diskusi per proyek.

---

## Di luar cakupan saat ini

1. **Gantt interaktif**. Jadwal ditampilkan sebagai hierarki milestone dan papan Kanban.
2. **Invoice dan termin pembayaran**. Sistem mencatat alokasi anggaran dan riwayat perubahannya.
3. **Lebih dari satu PM per proyek**.
4. **Email**. Notifikasi hanya lewat tabel `notifications`.
