# 03 — Arsitektur Teknis

## 1. Stack

| Layer      | Teknologi                                                                                                    |
| ---------- | ------------------------------------------------------------------------------------------------------------ |
| Backend    | Laravel 13, PHP 8.5                                                                                          |
| Bridge     | Inertia v3 (`Inertia::render`, deferred props, `useHttp`, optimistic updates)                                |
| Frontend   | React 19 + TypeScript, React Compiler, Vite 8 (via `vite-plus`)                                              |
| UI         | shadcn/ui (`new-york`, `neutral`), Radix UI, Tailwind CSS v4, `lucide-react`, `sonner`                       |
| Routing FE | Laravel Wayfinder — import dari `@/actions/...` dan `@/routes/...`, **tanpa hardcode URL**                   |
| Auth       | Laravel Fortify (sudah terpasang: login, register, verifikasi email, 2FA, passkey)                           |
| Database   | SQLite (dev) → MySQL 8 / PostgreSQL 16 (production)                                                          |
| Queue      | `database` driver (dev), Redis (production disarankan)                                                       |
| Storage    | Disk `public` (thumbnail, avatar), disk `local` privat (materi, submission, sertifikat), S3 untuk production |
| Testing    | Pest 5, Larastan, Pint                                                                                       |

## 2. Diagram Arsitektur

```mermaid
flowchart LR
    B[Browser<br/>React + Inertia] -- "Inertia request (XHR)" --> R[Routes<br/>web.php / lms.php]
    R --> M[Middleware<br/>auth, verified, role, active]
    M --> C[Controllers]
    C --> FR[Form Requests<br/>validasi]
    C --> P[Policies<br/>otorisasi]
    C --> A[Actions<br/>logika bisnis]
    A --> E[(Eloquent Models)]
    E --> DB[(Database)]
    A --> EV[Events]
    EV --> L[Listeners / Jobs]
    L --> Q[(Queue)]
    Q --> N[Notifications<br/>mail + database]
    Q --> PDF[Generate Sertifikat PDF]
    A --> S[(Storage<br/>local / public / s3)]
    C -- "Inertia::render(page, props)" --> B
```

## 3. Struktur Folder (tambahan)

Mengikuti struktur yang sudah ada, tanpa membuat base folder baru di luar konvensi Laravel.

```
app/
├── Actions/
│   ├── Fortify/                      (existing)
│   └── Lms/
│       ├── EnrollStudent.php
│       ├── MarkLessonComplete.php
│       ├── RecalculateCourseProgress.php
│       ├── StartQuizAttempt.php
│       ├── SubmitQuizAttempt.php       (auto-grading)
│       ├── SubmitAssignment.php
│       ├── GradeSubmission.php
│       ├── ReorderCurriculum.php
│       └── IssueCertificate.php
├── Enums/                            (UserRole, CourseStatus, LessonType, ...)
├── Events/                           (StudentEnrolled, CourseCompleted, SubmissionGraded, ...)
├── Http/
│   ├── Controllers/
│   │   ├── Settings/                 (existing)
│   │   ├── Admin/                    (UserController, CategoryController, CourseController, ReportController)
│   │   ├── Instructor/               (CourseController, SectionController, LessonController,
│   │   │                              QuizController, QuestionController, AssignmentController,
│   │   │                              SubmissionController, EnrollmentController,
│   │   │                              AnnouncementController, GradebookController)
│   │   ├── Student/                  (MyCourseController, LearnController, LessonCompletionController,
│   │   │                              QuizAttemptController, SubmissionController, CertificateController)
│   │   ├── CatalogController.php
│   │   ├── EnrollmentController.php
│   │   ├── CommentController.php
│   │   ├── ReviewController.php
│   │   ├── NotificationController.php
│   │   ├── FileDownloadController.php
│   │   └── DashboardController.php
│   ├── Middleware/
│   │   ├── HandleInertiaRequests.php (existing — tambah share: auth.user.role, unreadNotifications, flash)
│   │   ├── EnsureUserHasRole.php
│   │   └── EnsureUserIsActive.php
│   └── Requests/
│       ├── Settings/                 (existing)
│       ├── Admin/ ...
│       ├── Instructor/ ...           (StoreCourseRequest, UpdateCourseRequest, StoreLessonRequest, ...)
│       └── Student/ ...              (SubmitQuizRequest, StoreSubmissionRequest, ...)
├── Jobs/                             (GenerateCertificatePdf, ExportGradebook)
├── Listeners/
├── Models/                           (User existing + 17 model baru)
├── Notifications/                    (EnrolledInCourse, NewAnnouncement, AssignmentGraded, CertificateIssued, ...)
└── Policies/                         (CoursePolicy, LessonPolicy, QuizAttemptPolicy, SubmissionPolicy, CommentPolicy, ...)

routes/
├── web.php                           (existing — require file di bawah)
├── settings.php                      (existing)
├── admin.php
├── instructor.php
└── student.php

resources/js/
├── components/
│   ├── ui/                           (shadcn — ditambah via CLI, lihat 04-ui-ux.md)
│   └── lms/                          (CourseCard, CurriculumEditor, LessonPlayer, QuizRunner, ...)
├── layouts/
│   ├── app-layout.tsx                (existing)
│   └── learn-layout.tsx              (layout fokus course player)
├── pages/
│   ├── admin/ ...
│   ├── instructor/ ...
│   ├── student/ ...
│   ├── catalog/ ...
│   └── learn/ ...
└── types/
    └── lms.ts                        (tipe Course, Lesson, Enrollment, dsb.)
```

## 4. Role & Otorisasi

### 4.1 Lapisan Proteksi

1. **Middleware `role`** (`EnsureUserHasRole`) — membatasi grup route: `role:admin`, `role:instructor,admin`.
2. **Policy** — otorisasi level resource (kepemilikan kursus, status enrollment).
3. **Gate `Gate::before`** — admin lolos semua policy (kecuali aksi yang memang spesifik student, mis. submit kuis).
4. **Frontend** — props `can` dikirim dari controller untuk menampilkan/menyembunyikan tombol. Frontend **bukan** lapisan keamanan.

### 4.2 Matriks Hak Akses

| Aksi                             |  Admin   |      Instructor      |     Student      |    Guest     |
| -------------------------------- | :------: | :------------------: | :--------------: | :----------: |
| Kelola user & role               |    ✅    |          ❌          |        ❌        |      ❌      |
| Kelola kategori                  |    ✅    |          ❌          |        ❌        |      ❌      |
| Lihat katalog & detail kursus    |    ✅    |          ✅          |        ✅        |      ✅      |
| Buat kursus                      |    ✅    |          ✅          |        ❌        |      ❌      |
| Edit/hapus kursus                | ✅ semua |   ✅ milik sendiri   |        ❌        |      ❌      |
| Kelola section/lesson/kuis/tugas |    ✅    |   ✅ milik sendiri   |        ❌        |      ❌      |
| Enroll siswa manual              |    ✅    |   ✅ milik sendiri   |        ❌        |      ❌      |
| Self-enroll                      |    ❌    |          ❌          |        ✅        |      ❌      |
| Akses materi                     |    ✅    |   ✅ milik sendiri   | ✅ jika enrolled | Preview saja |
| Kerjakan kuis / submit tugas     |    ❌    |          ❌          | ✅ jika enrolled |      ❌      |
| Nilai tugas                      |    ✅    |   ✅ milik sendiri   |        ❌        |      ❌      |
| Buat pengumuman                  |    ✅    |   ✅ milik sendiri   |        ❌        |      ❌      |
| Komentar diskusi                 |    ✅    |          ✅          | ✅ jika enrolled |      ❌      |
| Pin/hapus komentar orang lain    |    ✅    | ✅ di kursus sendiri |        ❌        |      ❌      |
| Ulasan kursus                    |    ❌    |          ❌          | ✅ progres ≥ 50% |      ❌      |
| Gradebook & export               |    ✅    |   ✅ milik sendiri   |        ❌        |      ❌      |
| Lihat daftar student & progres   | ✅ semua |  ✅ kursus sendiri   |        ❌        |      ❌      |

### 4.3 Contoh Policy

```php
class CoursePolicy
{
    public function update(User $user, Course $course): bool
    {
        return $user->id === $course->instructor_id;
    }

    public function learn(User $user, Course $course): bool
    {
        return $user->id === $course->instructor_id
            || $course->enrollments()
                ->whereBelongsTo($user)
                ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
                ->exists();
    }
}
```

## 5. Routing

Semua route diberi nama agar bisa dipakai lewat Wayfinder. Ringkasan (prefix → name):

### 5.1 Publik / Umum

| Method | URI                                | Name                  | Controller                                                                                                                                                                                       |
| ------ | ---------------------------------- | --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| GET    | `/`                                | `home`                | `auth` — redirect ke `/dashboard`                                                                                                                                                                |
| GET    | `/courses`                         | `catalog.index`       | `CatalogController@index`                                                                                                                                                                        |
| GET    | `/courses/{course:slug}`           | `catalog.show`        | `CatalogController@show`                                                                                                                                                                         |
| GET    | `/certificates/{certificate:code}` | `certificates.verify` | `Student\CertificateController@verify`                                                                                                                                                           |
| GET    | `/dashboard`                       | `dashboard`           | `DashboardController` — satu halaman `dashboard`, prop `view`: `student` (`BuildStudentDashboard`) atau `teaching` (`BuildTeachingDashboard`; admin = semua kursus, instructor = kursus sendiri) |

### 5.2 Student (`auth`, `verified`, `role:student`)

| Method | URI                                     | Name                                                     |
| ------ | --------------------------------------- | -------------------------------------------------------- |
| POST   | `/courses/{course}/enroll`              | `enrollments.store`                                      |
| POST   | `/enroll-by-code`                       | `enrollments.code`                                       |
| GET    | `/my-courses`                           | `student.courses.index`                                  |
| GET    | `/learn/{course:slug}`                  | `learn.show` (redirect ke lesson terakhir)               |
| GET    | `/learn/{course:slug}/lessons/{lesson}` | `learn.lesson`                                           |
| POST   | `/lessons/{lesson}/complete`            | `lessons.complete`                                       |
| POST   | `/quizzes/{quiz}/attempts`              | `quiz-attempts.store`                                    |
| GET    | `/quiz-attempts/{attempt}`              | `quiz-attempts.show`                                     |
| PATCH  | `/quiz-attempts/{attempt}/answers`      | `quiz-attempts.answers.update` (autosave, via `useHttp`) |
| POST   | `/quiz-attempts/{attempt}/submit`       | `quiz-attempts.submit`                                   |
| POST   | `/assignments/{assignment}/submission`  | `submissions.store`                                      |
| GET    | `/my-certificates`                      | `student.certificates.index`                             |
| GET    | `/certificates/{certificate}/download`  | `certificates.download`                                  |
| POST   | `/courses/{course}/reviews`             | `reviews.store`                                          |

### 5.3 Instructor (`prefix: instructor`, `name: instructor.`, `role:instructor,admin`)

```php
Route::resource('courses', Instructor\CourseController::class);
Route::post('courses/{course}/publish', [Instructor\CourseController::class, 'publish'])->name('courses.publish');
Route::post('courses/{course}/enroll-code', [Instructor\CourseController::class, 'regenerateCode'])->name('courses.enroll-code');
Route::get('courses/{course}/curriculum', [Instructor\CurriculumController::class, 'edit'])->name('courses.curriculum');
Route::put('courses/{course}/curriculum/order', [Instructor\CurriculumController::class, 'reorder'])->name('courses.curriculum.reorder');
Route::resource('courses.sections', Instructor\SectionController::class)->shallow()->only(['store', 'update', 'destroy']);
Route::resource('sections.lessons', Instructor\LessonController::class)->shallow()->except(['index']);
Route::resource('quizzes.questions', Instructor\QuestionController::class)->shallow()->only(['store', 'update', 'destroy']);
Route::resource('courses.students', Instructor\EnrollmentController::class)->only(['index', 'store', 'destroy']);
Route::resource('courses.announcements', Instructor\AnnouncementController::class)->shallow()->except(['show']);
Route::get('assignments/{assignment}/submissions', [Instructor\SubmissionController::class, 'index'])->name('submissions.index');
Route::put('submissions/{submission}/grade', [Instructor\SubmissionController::class, 'grade'])->name('submissions.grade');
Route::get('courses/{course}/gradebook', [Instructor\GradebookController::class, 'show'])->name('gradebook.show');
Route::get('courses/{course}/gradebook/export', [Instructor\GradebookController::class, 'export'])->name('gradebook.export');
Route::get('students', [Instructor\StudentController::class, 'index'])->name('students.index');
Route::get('students/{student}', [Instructor\StudentController::class, 'show'])->name('students.show');
```

`Instructor\StudentController` dipakai bersama oleh admin & instructor. Cakupannya ditentukan oleh `visibleCourseIds()`: admin → semua kursus (dan semua user ber-role student, termasuk yang belum enroll); instructor → hanya kursus dengan `instructor_id` miliknya. Agregat progres (`withCount`/`withAvg` pada enrollments) selalu dibatasi ke kursus dalam cakupan, dan detail student di luar cakupan dijawab `404`.

### 5.4 Admin (`prefix: admin`, `name: admin.`, `role:admin`)

```php
Route::resource('users', Admin\UserController::class)->except(['show']);
Route::resource('categories', Admin\CategoryController::class)->except(['show']);
Route::get('courses', [Admin\CourseController::class, 'index'])->name('courses.index');
Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
```

### 5.5 Bersama (`auth`)

| Method | URI                          | Name                                                               |
| ------ | ---------------------------- | ------------------------------------------------------------------ |
| GET    | `/files/{type}/{id}`         | `files.download` (lampiran, video upload, submission — cek policy) |
| POST   | `/lessons/{lesson}/comments` | `comments.store`                                                   |
| DELETE | `/comments/{comment}`        | `comments.destroy`                                                 |
| GET    | `/notifications`             | `notifications.index`                                              |
| POST   | `/notifications/read-all`    | `notifications.read-all`                                           |

## 6. Logika Bisnis Kunci

### 6.1 Perhitungan Progres (`RecalculateCourseProgress`)

```
total     = lessons di course (yang sudah available)
selesai   = lesson_completions milik user untuk lesson di course
progress  = floor(selesai / total * 100)
jika progress == 100 dan semua quiz is_required lulus (attempt is_passed)
    → enrollment.status = completed, completed_at = now()
    → dispatch event CourseCompleted → IssueCertificate (queue)
```

Dipicu oleh: lesson complete, lesson dibuat/dihapus (recalculate semua enrollment kursus via job).

### 6.2 Kuis

- **Start:** cek enrollment, cek `max_attempts`, buat attempt `in_progress`, `expires_at = now + time_limit`. Jika ada attempt `in_progress` yang belum expired → lanjutkan attempt tersebut.
- **Autosave:** `PATCH answers` via `useHttp` (Inertia v3) — tidak memicu navigasi.
- **Submit:** dalam `DB::transaction`; tolak jika `now > expires_at + 30 detik` (grace period) → tandai `expired` dan nilai jawaban tersimpan. Grading:
    - `single_choice` / `true_false`: benar jika opsi terpilih `is_correct`.
    - `multiple_choice`: benar jika himpunan terpilih == himpunan benar.
    - `short_answer`: `mb_strtolower(trim())` dibandingkan dengan semua opsi.
- **Props ke frontend:** jangan pernah kirim `is_correct` saat attempt `in_progress`.

### 6.3 Akses Sequential

Jika `course.is_sequential`, lesson ke-n hanya terbuka jika semua lesson sebelumnya (urut `section.position`, `lesson.position`) sudah di `lesson_completions`. Dicek di `LessonPolicy@view` dan dikirim sebagai flag `is_locked` ke sidebar.

## 7. Inertia — Pola Props

- **Shared props** (`HandleInertiaRequests::share`): `auth.user` (id, name, email, avatar_url, role), `notifications.unread_count`, `flash` (success/error) → ditampilkan dengan `sonner`.
- **Deferred props** untuk data berat: statistik dashboard, gradebook, daftar diskusi. Tampilkan `Skeleton` saat loading.
- **Pagination**: kirim `paginate()` / `cursorPaginate()` hasil API Resource (`CourseResource`, `LessonResource`, ...) agar bentuk props konsisten dan field sensitif tidak bocor.
- **Infinite scroll** (Inertia v3) untuk katalog dan diskusi.
- **Optimistic update** untuk tandai selesai lesson & pin komentar.
- **Forms**: komponen `<Form>` Inertia + action Wayfinder, contoh:

```tsx
import { Form } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/Instructor/CourseController';

<Form {...store.form()}>
    {({ errors, processing }) => ( /* field shadcn */ )}
</Form>
```

## 8. File & Storage

| Jenis                         | Disk             | Akses                                                                           |
| ----------------------------- | ---------------- | ------------------------------------------------------------------------------- |
| Avatar, thumbnail kursus      | `public`         | URL publik (`storage:link`)                                                     |
| Lampiran lesson, video upload | `local` (privat) | `FileDownloadController` + policy, `Storage::download()` / `response()->file()` |
| Submission tugas              | `local`          | Hanya pemilik, instructor kursus, admin                                         |
| Sertifikat PDF                | `local`          | Pemilik + verifikasi publik via kode (tanpa file)                               |

Validasi upload: `mimes`, `max` (KB), nama file disimpan asli di kolom `file_name`/`name`, path di-generate (`Storage::putFile`).

## 9. Event, Queue & Notifikasi

| Event                   | Listener / Job                         | Notifikasi (mail + database)      |
| ----------------------- | -------------------------------------- | --------------------------------- |
| `StudentEnrolled`       | —                                      | `EnrolledInCourse` → student      |
| `AnnouncementPublished` | `NotifyCourseStudents` (queued, chunk) | `NewAnnouncement` → semua student |
| `AssignmentSubmitted`   | —                                      | `NewSubmission` → instructor      |
| `SubmissionGraded`      | —                                      | `AssignmentGraded` → student      |
| `CourseCompleted`       | `GenerateCertificatePdf` (job)         | `CertificateIssued` → student     |

Semua notification `implements ShouldQueue`. Jalankan worker: `php artisan queue:work` (sudah termasuk di `composer run dev`).

## 10. Keamanan

- Form Request untuk semua input; `authorize()` memanggil policy.
- Rate limit: login (Fortify, existing), `quiz-attempts.submit` & `answers.update` (`throttle:60,1`), enroll by code (`throttle:10,1`).
- Sanitasi HTML rich text sebelum disimpan (whitelist tag) untuk mencegah XSS — render di React via `dangerouslySetInnerHTML` hanya untuk konten yang sudah disanitasi.
- `EnsureUserIsActive` me-logout user nonaktif.
- Jangan expose `enroll_code` ke student; jangan expose kunci jawaban selama attempt berjalan.

## 11. Testing Strategy

| Level              | Cakupan                                                                                                                   |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------- |
| Feature (Pest)     | Setiap controller: otorisasi (403 untuk role/pemilik salah), validasi, happy path, `assertInertia` untuk komponen & props |
| Action / Unit      | Grading kuis per tipe soal, perhitungan progres, aturan sequential, aturan sertifikat                                     |
| Notification/Queue | `Notification::fake()`, `Queue::fake()`, `Event::fake()`                                                                  |
| Storage            | `Storage::fake('local')` untuk upload & download                                                                          |

Contoh:

```php
it('prevents students from editing a course', function () {
    $course = Course::factory()->create();

    $this->actingAs(User::factory()->student()->create())
        ->put(route('instructor.courses.update', $course), ['title' => 'X'])
        ->assertForbidden();
});
```

## 12. Deployment Checklist

- `.env`: `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, `DB_CONNECTION=mysql|pgsql`, `QUEUE_CONNECTION=redis|database`, `FILESYSTEM_DISK`, mail SMTP.
- `php artisan migrate --force`, `php artisan storage:link`, `npm run build`.
- Worker queue (Supervisor / Laravel Cloud background process) dan scheduler (`schedule:run`) untuk job berkala (mis. auto-expire attempt kuis, pengingat deadline tugas H-1).
