# 01 — Product Requirements Document (PRD)

| Atribut       | Nilai                                      |
| ------------- | ------------------------------------------ |
| Produk        | LMS Pembelajaran                           |
| Versi Dokumen | 1.0                                        |
| Tanggal       | 2 Oktober 2026                             |
| Status        | Draft                                      |
| Platform      | Web (responsive, desktop & mobile browser) |

---

## 1. Latar Belakang

Proses belajar-mengajar membutuhkan satu tempat terpusat untuk menyimpan materi, memberi tugas, mengadakan kuis, serta memantau perkembangan siswa. Saat ini materi sering tersebar di grup chat, Google Drive, dan email sehingga sulit dilacak, progres siswa tidak terukur, dan penilaian dilakukan manual.

## 2. Tujuan Produk

1. Menyediakan platform terpusat untuk membuat dan mengelola kursus/kelas online.
2. Memudahkan siswa belajar secara terstruktur (bab → materi) dengan progres yang jelas.
3. Mengotomatiskan penilaian kuis dan menyederhanakan penilaian tugas.
4. Memberi pengajar & admin data perkembangan belajar (laporan dan dashboard).

## 3. Metrik Keberhasilan (KPI)

| Metrik                                             | Target 3 bulan setelah rilis |
| -------------------------------------------------- | ---------------------------- |
| Course completion rate                             | ≥ 40%                        |
| Siswa aktif mingguan (WAU) / total siswa terdaftar | ≥ 60%                        |
| Rata-rata waktu penilaian tugas oleh pengajar      | ≤ 3 hari                     |
| Error rate halaman (5xx)                           | < 0,5%                       |
| Waktu muat halaman (p95)                           | < 2 detik                    |

## 4. Persona & Role

| Role           | Deskripsi                                           | Kebutuhan Utama                                                                                          |
| -------------- | --------------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| **Admin**      | Pengelola platform (sekolah / lembaga / perusahaan) | Kelola user & role, kategori, moderasi kursus, laporan global, pengaturan aplikasi                       |
| **Instructor** | Guru / dosen / trainer                              | Membuat kursus, menyusun materi, membuat kuis & tugas, menilai, memantau siswa, membuat pengumuman       |
| **Student**    | Siswa / peserta                                     | Mencari & mendaftar kursus, belajar materi, mengerjakan kuis & tugas, melihat nilai, mendapat sertifikat |
| _Guest_        | Pengunjung belum login                              | Melihat katalog & detail kursus publik, registrasi                                                       |

> Satu user memiliki satu role utama (`users.role`). Admin dapat melakukan semua aksi Instructor.

## 5. Scope

### 5.1 In Scope (MVP — Rilis 1)

- Autentikasi (sudah tersedia via Fortify: login, register, verifikasi email, reset password, 2FA, passkey).
- Manajemen role (admin, instructor, student).
- Manajemen kategori kursus.
- Manajemen kursus: CRUD, thumbnail, status (draft/published/archived), level, visibilitas, enroll code.
- Struktur kursus: Section dan Lesson (tipe: video, teks, file, kuis), drag-and-drop urutan.
- Enrollment: self-enroll (kursus publik), enroll dengan kode, enroll manual oleh instructor/admin.
- Player materi: navigasi materi, tandai selesai, progress bar.
- Kuis: pilihan ganda, multi-jawaban, benar/salah, isian singkat; batas waktu; batas percobaan; nilai minimal lulus; auto-grading.
- Tugas: deskripsi, deadline, lampiran; submission file/teks; penilaian + feedback.
- Pengumuman per kursus.
- Diskusi / komentar per lesson (threaded 1 level).
- Dashboard per role.
- Gradebook (rekap nilai) per kursus, export CSV.
- Notifikasi in-app + email (enroll, tugas baru, nilai keluar, pengumuman).
- Sertifikat PDF otomatis saat kursus selesai 100% dan lulus semua kuis wajib.
- Ulasan & rating kursus.

### 5.2 Out of Scope (Rilis Berikutnya)

- Pembayaran / kursus berbayar (payment gateway).
- Live class / video conference terintegrasi.
- Aplikasi mobile native.
- Gamifikasi (badge, leaderboard, poin).
- Multi-tenant (banyak lembaga dalam 1 instance).
- Bank soal lintas kursus & random question pool.
- SCORM / xAPI.

## 6. Kebutuhan Fungsional

Kode: `FR-<modul>-<nomor>`. Prioritas: **P0** wajib MVP, **P1** penting, **P2** nice to have.

### 6.1 Autentikasi & Profil (AUTH)

| ID         | Kebutuhan                                                      | Prioritas |
| ---------- | -------------------------------------------------------------- | --------- |
| FR-AUTH-01 | User dapat registrasi; role default `student`                  | P0        |
| FR-AUTH-02 | Login dengan email/password, passkey, 2FA (sudah ada)          | P0        |
| FR-AUTH-03 | User dapat mengubah profil: nama, email, avatar, bio, nomor HP | P0        |
| FR-AUTH-04 | User yang dinonaktifkan admin tidak dapat login                | P1        |

### 6.2 Manajemen User (USR) — Admin

| ID        | Kebutuhan                                                                    | Prioritas |
| --------- | ---------------------------------------------------------------------------- | --------- |
| FR-USR-01 | Admin melihat daftar user dengan pencarian, filter role & status, pagination | P0        |
| FR-USR-02 | Admin membuat user baru dan menetapkan role                                  | P0        |
| FR-USR-03 | Admin mengubah role dan status aktif user                                    | P0        |
| FR-USR-04 | Admin import user via CSV                                                    | P2        |

### 6.3 Kategori (CAT) — Admin

| ID        | Kebutuhan                                             | Prioritas |
| --------- | ----------------------------------------------------- | --------- |
| FR-CAT-01 | CRUD kategori (nama, slug, deskripsi, ikon)           | P0        |
| FR-CAT-02 | Kategori tidak bisa dihapus jika masih dipakai kursus | P0        |

### 6.4 Kursus (CRS)

| ID        | Kebutuhan                                                                                             | Prioritas |
| --------- | ----------------------------------------------------------------------------------------------------- | --------- |
| FR-CRS-01 | Instructor membuat kursus: judul, slug, ringkasan, deskripsi, kategori, level, thumbnail, bahasa      | P0        |
| FR-CRS-02 | Kursus memiliki status `draft`, `published`, `archived`; hanya `published` yang tampil di katalog     | P0        |
| FR-CRS-03 | Kursus memiliki visibilitas `public` (bisa self-enroll) atau `private` (butuh enroll code / undangan) | P0        |
| FR-CRS-04 | Sistem membuat `enroll_code` unik 8 karakter; instructor dapat me-regenerate                          | P1        |
| FR-CRS-05 | Instructor hanya dapat mengelola kursus miliknya; admin dapat mengelola semua                         | P0        |
| FR-CRS-06 | Kursus dapat diduplikasi (beserta section & lesson, tanpa siswa)                                      | P2        |
| FR-CRS-07 | Kursus dengan siswa terdaftar tidak bisa dihapus permanen — hanya di-archive (soft delete)            | P0        |
| FR-CRS-08 | Kursus dapat memiliki tanggal mulai & selesai (opsional)                                              | P1        |

### 6.5 Section & Lesson (LSN)

| ID        | Kebutuhan                                                                                          | Prioritas |
| --------- | -------------------------------------------------------------------------------------------------- | --------- |
| FR-LSN-01 | Instructor membuat section (bab) berurutan dalam kursus                                            | P0        |
| FR-LSN-02 | Instructor membuat lesson dalam section dengan tipe: `video`, `text`, `file`, `quiz`, `assignment` | P0        |
| FR-LSN-03 | Lesson video mendukung URL YouTube/Vimeo atau upload file (mp4)                                    | P0        |
| FR-LSN-04 | Lesson teks menggunakan rich text editor                                                           | P0        |
| FR-LSN-05 | Lesson dapat memiliki lampiran (pdf, docx, pptx, zip; max 20 MB per file)                          | P0        |
| FR-LSN-06 | Urutan section & lesson dapat diubah dengan drag-and-drop                                          | P1        |
| FR-LSN-07 | Lesson dapat ditandai `is_preview` (bisa dilihat tanpa enroll)                                     | P1        |
| FR-LSN-08 | Lesson dapat dijadwalkan (`available_at`)                                                          | P2        |
| FR-LSN-09 | Opsi "sequential": siswa harus menyelesaikan lesson sebelumnya untuk membuka berikutnya            | P1        |

### 6.6 Enrollment (ENR)

| ID        | Kebutuhan                                                       | Prioritas |
| --------- | --------------------------------------------------------------- | --------- |
| FR-ENR-01 | Student mendaftar sendiri ke kursus `public` + `published`      | P0        |
| FR-ENR-02 | Student mendaftar ke kursus `private` memakai enroll code       | P0        |
| FR-ENR-03 | Instructor/admin menambah atau mengeluarkan siswa secara manual | P0        |
| FR-ENR-04 | Satu student hanya punya satu enrollment per kursus (unique)    | P0        |
| FR-ENR-05 | Status enrollment: `active`, `completed`, `dropped`             | P0        |
| FR-ENR-06 | Kapasitas maksimal siswa per kursus (opsional)                  | P2        |

### 6.7 Belajar & Progres (PRG)

| ID        | Kebutuhan                                                                                             | Prioritas |
| --------- | ----------------------------------------------------------------------------------------------------- | --------- |
| FR-PRG-01 | Student membuka course player: sidebar daftar materi + konten materi                                  | P0        |
| FR-PRG-02 | Student menandai lesson selesai (video/teks/file); kuis selesai saat lulus; tugas selesai saat submit | P0        |
| FR-PRG-03 | Progres kursus = lesson selesai / total lesson (persen), disimpan di enrollment                       | P0        |
| FR-PRG-04 | Tombol "Lanjutkan belajar" membuka lesson terakhir yang diakses                                       | P1        |
| FR-PRG-05 | Saat progres 100% dan semua kuis wajib lulus → enrollment `completed` + sertifikat diterbitkan        | P0        |

### 6.8 Kuis (QZ)

| ID       | Kebutuhan                                                                                                                                         | Prioritas |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------- | --------- |
| FR-QZ-01 | Instructor membuat kuis: judul, instruksi, durasi (menit, opsional), max attempts, passing score (%), acak soal, tampilkan jawaban setelah submit | P0        |
| FR-QZ-02 | Tipe soal: `single_choice`, `multiple_choice`, `true_false`, `short_answer`                                                                       | P0        |
| FR-QZ-03 | Setiap soal punya bobot poin & penjelasan (opsional)                                                                                              | P0        |
| FR-QZ-04 | Student memulai attempt; timer berjalan di server (`started_at` + durasi)                                                                         | P0        |
| FR-QZ-05 | Jawaban tersimpan otomatis (autosave) saat berpindah soal                                                                                         | P1        |
| FR-QZ-06 | Auto-submit saat waktu habis; submit lewat waktu ditolak server                                                                                   | P0        |
| FR-QZ-07 | Auto-grading untuk semua tipe; `short_answer` dicocokkan case-insensitive dengan daftar jawaban benar                                             | P0        |
| FR-QZ-08 | Instructor dapat override nilai per jawaban                                                                                                       | P2        |
| FR-QZ-09 | Nilai yang dipakai: nilai attempt tertinggi                                                                                                       | P0        |

### 6.9 Tugas (ASG)

| ID        | Kebutuhan                                                                                                                        | Prioritas |
| --------- | -------------------------------------------------------------------------------------------------------------------------------- | --------- |
| FR-ASG-01 | Instructor membuat tugas: instruksi, deadline, nilai maksimal, tipe submission (`file`, `text`, `both`), ekstensi file diizinkan | P0        |
| FR-ASG-02 | Student submit sebelum deadline; boleh resubmit sampai dinilai                                                                   | P0        |
| FR-ASG-03 | Opsi menerima keterlambatan (`allow_late`); submission telat ditandai `is_late`                                                  | P1        |
| FR-ASG-04 | Instructor menilai: skor + feedback; student mendapat notifikasi                                                                 | P0        |
| FR-ASG-05 | Instructor mengunduh semua submission sebagai ZIP                                                                                | P2        |

### 6.10 Komunikasi (COM)

| ID        | Kebutuhan                                                                          | Prioritas |
| --------- | ---------------------------------------------------------------------------------- | --------- |
| FR-COM-01 | Instructor membuat pengumuman per kursus; siswa mendapat notifikasi                | P0        |
| FR-COM-02 | Diskusi di tiap lesson: komentar + balasan (1 level); instructor dapat pin & hapus | P1        |
| FR-COM-03 | Notifikasi in-app (ikon lonceng + badge) & email                                   | P0        |
| FR-COM-04 | Student memberi rating 1–5 + ulasan setelah progres ≥ 50%                          | P1        |

### 6.11 Laporan (RPT)

| ID        | Kebutuhan                                                                                                                                                          | Prioritas |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------- |
| FR-RPT-01 | Gradebook per kursus: siswa × kuis/tugas, rata-rata, status                                                                                                        | P0        |
| FR-RPT-02 | Export gradebook ke CSV                                                                                                                                            | P1        |
| FR-RPT-03 | Dashboard admin: total user per role, total kursus, enrollment per bulan, kursus terpopuler                                                                        | P1        |
| FR-RPT-04 | Dashboard instructor: siswa aktif, tugas belum dinilai, rata-rata progres per kursus                                                                               | P0        |
| FR-RPT-05 | Admin melihat daftar **semua** student beserta progresnya (jumlah kursus, kursus selesai, rata-rata progres, aktivitas terakhir), dengan pencarian & filter kursus | P0        |
| FR-RPT-06 | Instructor melihat daftar student yang terdaftar di **kursus miliknya saja** beserta progresnya; angka progres hanya dihitung dari kursus miliknya                 | P0        |
| FR-RPT-07 | Detail student: progres per kursus (status, persen, lesson terakhir, tanggal daftar/selesai), dibatasi kursus yang boleh dilihat viewer                            | P0        |

### 6.12 Sertifikat (CRT)

| ID        | Kebutuhan                                                          | Prioritas |
| --------- | ------------------------------------------------------------------ | --------- |
| FR-CRT-01 | Sertifikat PDF dengan nomor unik, nama siswa, nama kursus, tanggal | P0        |
| FR-CRT-02 | Halaman verifikasi publik `/certificates/{code}`                   | P1        |

## 7. User Stories Utama & Acceptance Criteria

**US-01 — Student mendaftar kursus**

> Sebagai student, saya ingin mendaftar ke kursus agar bisa mengakses materinya.

- Given kursus `published` & `public`, When student klik "Daftar", Then enrollment `active` dibuat dan diarahkan ke course player.
- Given kursus `private`, When student memasukkan enroll code benar, Then enrollment dibuat; kode salah → pesan error validasi.
- Given student sudah terdaftar, Then tombol berubah menjadi "Lanjutkan Belajar".

**US-02 — Instructor menyusun materi**

> Sebagai instructor, saya ingin menyusun bab & materi agar siswa belajar terstruktur.

- Instructor dapat menambah section, menambah lesson per tipe, dan mengubah urutan.
- Kursus tidak bisa di-publish jika belum punya minimal 1 section dan 1 lesson.

**US-03 — Student mengerjakan kuis**

- Attempt baru ditolak jika `max_attempts` tercapai.
- Jika durasi diisi, sisa waktu dihitung dari server; saat habis, attempt di-submit otomatis.
- Setelah submit, skor & status lulus tampil; kunci jawaban tampil hanya jika `show_answers = true`.

**US-04 — Instructor menilai tugas**

- Daftar submission dapat difilter: belum dinilai / sudah dinilai / telat.
- Skor tidak boleh melebihi `max_score`.
- Setelah dinilai, student menerima notifikasi dan melihat feedback.

**US-06 — Admin & instructor memantau progres student**

> Sebagai admin/instructor, saya ingin melihat siapa saja student saya dan sejauh mana progresnya agar bisa membantu yang tertinggal.

- Admin melihat semua user ber-role student, termasuk yang belum mendaftar kursus apa pun.
- Instructor hanya melihat student yang punya enrollment `active`/`completed` di kursus miliknya; student yang hanya `dropped` tidak tampil.
- Jumlah kursus, kursus selesai, dan rata-rata progres untuk instructor hanya dihitung dari kursus miliknya.
- Filter kursus hanya menerima kursus yang boleh dilihat; kursus milik instructor lain → error validasi.
- Instructor membuka detail student yang tidak terdaftar di kursusnya → 404 (tidak membocorkan keberadaan data).

**US-05 — Student mendapat sertifikat**

- Ketika lesson terakhir selesai dan semua kuis wajib lulus, enrollment menjadi `completed`, sertifikat dibuat (queue), dan student mendapat notifikasi beserta link unduhan.

## 8. Aturan Bisnis

| Kode  | Aturan                                                                                                                      |
| ----- | --------------------------------------------------------------------------------------------------------------------------- |
| BR-01 | Hanya pemilik kursus (instructor) & admin yang dapat mengubah kursus                                                        |
| BR-02 | Konten lesson (kecuali `is_preview`) hanya dapat diakses student ber-enrollment `active`/`completed`                        |
| BR-03 | Kuis yang sudah memiliki attempt tidak boleh dihapus soalnya — hanya bisa diedit teks/penjelasan (menjaga integritas nilai) |
| BR-04 | Persentase progres dihitung ulang setiap ada lesson selesai, lesson ditambah, atau lesson dihapus                           |
| BR-05 | Nomor sertifikat format `CERT-{YYYY}-{8 char random}` dan unik                                                              |
| BR-06 | File upload disimpan privat; diakses via route ter-otorisasi (bukan URL publik), kecuali thumbnail & avatar                 |

## 9. Kebutuhan Non-Fungsional

| Kategori        | Kebutuhan                                                                                                                                     |
| --------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Performa        | p95 response < 500 ms untuk halaman utama; eager loading untuk mencegah N+1; pagination di semua list                                         |
| Skalabilitas    | Mendukung 1.000 user aktif bersamaan pada 1 server menengah; pekerjaan berat (email, PDF, export) via queue                                   |
| Keamanan        | Otorisasi via Policy di setiap aksi; validasi via Form Request; CSRF; rate limit login & submit kuis; validasi MIME file upload; 2FA tersedia |
| Ketersediaan    | Uptime 99,5%                                                                                                                                  |
| Aksesibilitas   | Komponen shadcn/Radix (keyboard & screen reader friendly), kontras warna WCAG AA                                                              |
| UX              | Responsive (≥ 360 px), dark mode (sudah ada appearance setting), feedback toast (sonner)                                                      |
| Lokalisasi      | Bahasa Indonesia sebagai default UI; format tanggal `d MMM yyyy`, zona waktu `Asia/Jakarta`                                                   |
| Maintainability | Test Pest untuk setiap fitur; Pint; PHPStan (Larastan); TypeScript strict                                                                     |
| Backup          | Backup database harian, retensi 14 hari                                                                                                       |

## 10. Asumsi & Dependensi

- Email dikirim via SMTP (mis. Mailgun/SES) — dikonfigurasi di `.env`.
- Video besar disarankan via YouTube/Vimeo unlisted untuk menghemat storage.
- Paket tambahan yang dibutuhkan (perlu persetujuan sebelum diinstal): rich text editor (mis. Tiptap), drag-and-drop (mis. `@dnd-kit`), generator PDF (mis. `barryvdh/laravel-dompdf` atau `spatie/laravel-pdf`), chart (`recharts`, dipakai komponen chart shadcn).

## 11. Risiko

| Risiko                                     | Mitigasi                                                       |
| ------------------------------------------ | -------------------------------------------------------------- |
| Storage cepat penuh karena video           | Batasi ukuran upload, sarankan embed YouTube/Vimeo, gunakan S3 |
| Kecurangan kuis (timer di klien)           | Waktu & validasi deadline di server                            |
| Kehilangan jawaban kuis saat koneksi putus | Autosave per soal                                              |
| Scope creep                                | Patuhi pembagian P0/P1/P2 dan roadmap                          |
