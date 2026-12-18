# 06 — Roadmap Implementasi

Estimasi untuk 1–2 developer full-stack. Setiap fase diakhiri dengan test Pest hijau, `vendor/bin/pint --dirty`, `npm run types:check`, dan demo.

## Ringkasan Fase

| Fase | Fokus                   | Estimasi   | Output                                                                       |
| ---- | ----------------------- | ---------- | ---------------------------------------------------------------------------- |
| 0    | Fondasi                 | 3 hari     | Role, enum, middleware, layout & navigasi per role, komponen shadcn tambahan |
| 1    | Kursus & Kurikulum      | 1,5 minggu | CRUD kategori, kursus, section, lesson, lampiran                             |
| 2    | Katalog & Enrollment    | 1 minggu   | Katalog, detail kursus, enroll, kelola siswa                                 |
| 3    | Course Player & Progres | 1 minggu   | Learn layout, tandai selesai, progres, sequential                            |
| 4    | Kuis                    | 1,5 minggu | Builder soal, pengerjaan, timer, autosave, grading                           |
| 5    | Tugas & Penilaian       | 1 minggu   | Submission, penilaian, gradebook, export CSV                                 |
| 6    | Komunikasi              | 1 minggu   | Pengumuman, diskusi, notifikasi, ulasan                                      |
| 7    | Sertifikat & Dashboard  | 1 minggu   | PDF sertifikat, verifikasi, dashboard 3 role, laporan admin                  |
| 8    | Hardening & Rilis       | 1 minggu   | Performa, keamanan, UAT, deployment                                          |

**Total ± 10 minggu.**

---

## Fase 0 — Fondasi

- [x] Persetujuan dependency: komponen shadcn tambahan, Tiptap, `@dnd-kit`, `recharts`, paket PDF (PDF diinstal di Fase 7).
- [x] `php artisan make:enum` untuk semua enum di [02-erd.md §4](02-erd.md#4-enum-php-backed-enum-di-appenums).
- [x] Migration `add_lms_columns_to_users_table`; update `User` (fillable, casts `role` → `UserRole`, helper `isAdmin()`, `isInstructor()`, `isStudent()`).
- [x] `UserFactory` state: `admin()`, `instructor()`, `student()`, `inactive()`.
- [x] Middleware `EnsureUserHasRole` (alias `role`) & `EnsureUserIsActive`, daftarkan di `bootstrap/app.php`.
- [x] `Gate::before` untuk admin di `AppServiceProvider`.
- [x] `HandleInertiaRequests`: `auth.user.role` & `flash` sudah ter-share. `notifications.unread_count` dipindah ke Fase 6 (butuh tabel `notifications`).
- [x] Sidebar dinamis per role di `app-sidebar.tsx`.
- [x] Toaster `sonner` membaca flash.
- [x] `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`.
- [ ] File bahasa `lang/id` (terjemahan pesan validasi).
- [x] Tambah komponen shadcn (lihat [04-ui-ux.md §2.2](04-ui-ux.md#22-perlu-ditambahkan)).
- [x] Komponen dasar: `DataTable`, `EmptyState`, `StatCard`, `DateTimePicker`, `RichTextEditor`.
- [x] Test: akses route per role (403), user nonaktif tidak bisa login.

## Fase 1 — Kursus & Kurikulum

- [x] Model + migration + factory: `Category`, `Course`, `Section`, `Lesson`, `LessonAttachment`.
- [x] `Admin\CategoryController` (CRUD, tolak hapus jika dipakai).
- [x] `Instructor\CourseController` (index, create, store, edit, update, destroy, publish, regenerateCode) + `CoursePolicy`.
- [x] Upload thumbnail (disk `public`), slug otomatis unik, enroll code otomatis.
- [x] `CurriculumController` + `SectionController` + `LessonController` + `ReorderCurriculum` action.
- [x] Upload lampiran (disk privat) + `FileDownloadController`.
- [x] Halaman: `instructor/courses/*`, `curriculum.tsx`, `lessons/edit.tsx`, `admin/categories`.
- [x] Test: owner vs non-owner, validasi publish (minimal 1 bab & 1 materi), reorder, upload & download privat.
- [x] Sanitasi HTML rich text (`App\Casts\SanitizedHtml`, symfony/html-sanitizer).
- [ ] Tipe materi Kuis & Tugas (dibuka di Fase 4 & 5).

## Fase 2 — Katalog & Enrollment

- [x] `CatalogController` (filter kategori, level, search; infinite scroll; hanya published + public/private tampil, konten private tetap butuh kode).
- [x] `Enrollment` model + `EnrollStudent` action (cek kuota, duplikat, status kursus).
- [x] Enroll by code (throttle).
- [x] `Instructor\EnrollmentController` (list siswa, tambah manual via combobox, keluarkan).
- [x] Halaman: `catalog/index.tsx`, `catalog/show.tsx`, `student/courses/index.tsx`, `instructor/courses/students.tsx`.
- [x] Test: enroll public, enroll kode salah/benar, kursus draft tidak bisa di-enroll, duplikat ditolak.

## Fase 3 — Course Player & Progres

- [x] `learn-layout.tsx`, `LearnSidebar`, `LessonPlayer` (YouTube/Vimeo embed, video upload stream, HTML, file).
- [x] `LessonCompletion` model, `MarkLessonComplete`, `RecalculateCourseProgress`.
- [x] `last_lesson_id` untuk "Lanjutkan belajar".
- [x] `LessonPolicy@view`: enrolled / preview / sequential lock / `available_at`.
- [x] Optimistic update tandai selesai.
- [x] Test: akses tanpa enroll (403), preview boleh, sequential lock, perhitungan progres.
- [x] Hitung ulang progres semua siswa saat materi ditambah/dihapus (`RecalculateCourseProgressJob`, butuh queue worker).
- [x] Syarat lulus kuis wajib sebelum enrollment `completed` (kuis wajib baru dihitung selesai setelah lulus).

## Fase 4 — Kuis

- [x] Model: `Quiz`, `Question`, `QuestionOption`, `QuizAttempt`, `QuizAnswer`.
- [x] Builder soal (`QuestionForm`) + validasi aturan opsi per tipe.
- [x] `StartQuizAttempt`, autosave answers (`useHttp`), `SubmitQuizAttempt` (grading).
- [x] `QuizRunner`, `QuizTimer`, `QuizResult`.
- [x] Scheduler: expire attempt yang lewat waktu.
- [x] Proteksi: kunci jawaban tidak dikirim selama attempt; soal tidak bisa dihapus jika ada attempt.
- [x] Test (wajib detail): grading tiap tipe, max attempts, submit lewat waktu, nilai tertinggi, kunci jawaban tidak bocor di props.

## Fase 5 — Tugas & Penilaian

- [x] Model: `Assignment`, `AssignmentSubmission`.
- [x] `SubmitAssignment` (cek deadline, `allow_late`, ekstensi, ukuran; resubmit menimpa file lama).
- [x] `Instructor\SubmissionController` (filter, grade) + `GradeSubmissionDialog`.
- [x] `GradebookController` (deferred props) + export CSV (streamed download).
- [x] Test: submit telat, resubmit setelah dinilai ditolak, skor > max ditolak, akses file submission.
- [x] Halaman Penilaian (semua tugas pengajar, yang belum dinilai paling atas).
- [x] Kembalikan tugas untuk revisi (status `returned`, siswa bisa kumpulkan ulang).
- [ ] Unduh semua submission sebagai ZIP (P2).

## Fase 6 — Komunikasi

- [x] `php artisan make:notifications-table`; semua notification queued (mail + database, `ShouldQueueAfterCommit`): `EnrolledInCourse`, `NewAnnouncement`, `NewSubmission`, `AssignmentGraded`, `CommentReplied`.
- [x] `Announcement` + notifikasi ke siswa (job `NotifyCourseStudents`, chunk).
- [x] `Comment` (thread 1 level, pin, soft delete) + `LessonDiscussion` (deferred + infinite scroll manual).
- [x] `CourseReview` (syarat progres ≥ 50%) + rating rata-rata di katalog (`withAvg`).
- [x] `NotificationBell` + halaman notifikasi + mark as read.
- [x] Test: `Notification::fake()` untuk tiap event, otorisasi komentar & ulasan.

## Fase 7 — Sertifikat & Dashboard

- [ ] `Certificate` + `IssueCertificate` + job `GenerateCertificatePdf` (template Blade → PDF).
- [ ] Halaman verifikasi publik & daftar sertifikat saya.
- [x] `DashboardController` render `dashboard` per role (`BuildStudentDashboard` / `BuildTeachingDashboard`) + chart.
- [x] Halaman Siswa (`Instructor\StudentController`): admin melihat semua student & progres, instructor hanya student di kursus miliknya; detail progres per kursus.
- [ ] `Admin\UserController`, `Admin\CourseController`, `Admin\ReportController`.
- [ ] Test: sertifikat terbit hanya jika syarat terpenuhi, kode unik. (Dashboard per role & halaman Siswa sudah ditest.)

## Fase 8 — Hardening & Rilis

- [ ] Audit N+1 (`Model::preventLazyLoading()` di non-production).
- [ ] Index database sesuai [02-erd.md](02-erd.md), cek query lambat.
- [ ] Sanitasi HTML rich text, review policy semua route (`php artisan route:list --except-vendor`).
- [ ] Rate limit endpoint sensitif.
- [ ] `LmsDemoSeeder` (1 admin, 3 instructor, 30 student, 5 kursus lengkap) untuk UAT.
- [ ] UAT dengan perwakilan tiap role; perbaikan bug.
- [ ] Setup production: DB, queue worker, scheduler, storage S3, mail, backup.
- [ ] `php artisan test --compact`, `composer run ci:check` hijau.

---

## Definition of Done (per fitur)

1. Migration, model, factory, (seeder bila perlu) dibuat dengan `php artisan make:*`.
2. Validasi via Form Request, otorisasi via Policy.
3. Halaman React memakai komponen shadcn, URL via Wayfinder, responsive & dark mode OK.
4. State loading, kosong, dan error ditangani.
5. Test Pest untuk happy path + otorisasi + validasi penting, lulus.
6. `vendor/bin/pint --dirty`, `npm run check`, `npm run types:check` bersih.

## Akun Demo (Seeder)

| Role       | Email               | Password |
| ---------- | ------------------- | -------- |
| Admin      | admin@lms.test      | password |
| Instructor | instructor@lms.test | password |
| Student    | student@lms.test    | password |
