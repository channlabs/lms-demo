# 02 — Entity Relationship Diagram & Data Dictionary

## 1. Diagram ERD

> Render dengan viewer yang mendukung Mermaid (GitHub, VS Code + ekstensi Markdown Preview Mermaid, atau https://mermaid.live).

```mermaid
erDiagram
    users ||--o{ courses : "mengajar (instructor_id)"
    users ||--o{ enrollments : "mendaftar"
    users ||--o{ lesson_completions : "menyelesaikan"
    users ||--o{ quiz_attempts : "mengerjakan"
    users ||--o{ assignment_submissions : "mengumpulkan"
    users ||--o{ comments : "menulis"
    users ||--o{ course_reviews : "mengulas"
    users ||--o{ certificates : "menerima"
    users ||--o{ announcements : "membuat"

    categories ||--o{ courses : "mengelompokkan"

    courses ||--o{ sections : "memiliki"
    courses ||--o{ lessons : "memiliki"
    courses ||--o{ enrollments : "diikuti"
    courses ||--o{ announcements : "memiliki"
    courses ||--o{ course_reviews : "diulas"
    courses ||--o{ certificates : "menerbitkan"

    sections ||--o{ lessons : "berisi"

    lessons ||--o{ lesson_attachments : "melampirkan"
    lessons ||--o| quizzes : "bertipe quiz"
    lessons ||--o| assignments : "bertipe assignment"
    lessons ||--o{ lesson_completions : "diselesaikan"
    lessons ||--o{ comments : "didiskusikan"

    quizzes ||--o{ questions : "berisi"
    questions ||--o{ question_options : "memiliki"
    quizzes ||--o{ quiz_attempts : "dikerjakan"
    quiz_attempts ||--o{ quiz_answers : "berisi"
    questions ||--o{ quiz_answers : "dijawab"

    assignments ||--o{ assignment_submissions : "menerima"

    enrollments ||--o| certificates : "menghasilkan"
    comments ||--o{ comments : "dibalas (parent_id)"

    users {
        bigint id PK
        string name
        string email UK
        string role "admin|instructor|student"
        string avatar_path "nullable"
        string phone "nullable"
        text bio "nullable"
        boolean is_active
        timestamp email_verified_at
        string password
        timestamps timestamps
    }

    categories {
        bigint id PK
        string name
        string slug UK
        text description "nullable"
        string icon "nullable (nama icon lucide)"
        timestamps timestamps
    }

    courses {
        bigint id PK
        bigint instructor_id FK
        bigint category_id FK "nullable"
        string title
        string slug UK
        string summary "nullable"
        longtext description "nullable"
        string thumbnail_path "nullable"
        string level "beginner|intermediate|advanced"
        string language
        string status "draft|published|archived"
        string visibility "public|private"
        string enroll_code UK
        boolean is_sequential
        unsigned_int max_students "nullable"
        timestamp starts_at "nullable"
        timestamp ends_at "nullable"
        timestamp published_at "nullable"
        timestamps timestamps
        timestamp deleted_at "soft delete"
    }

    sections {
        bigint id PK
        bigint course_id FK
        string title
        text description "nullable"
        unsigned_int position
        timestamps timestamps
    }

    lessons {
        bigint id PK
        bigint course_id FK
        bigint section_id FK
        string title
        string type "video|text|file|quiz|assignment"
        longtext content "nullable (HTML)"
        string video_provider "nullable youtube|vimeo|upload"
        string video_url "nullable"
        string video_path "nullable"
        unsigned_int duration_minutes "nullable"
        boolean is_preview
        unsigned_int position
        timestamp available_at "nullable"
        timestamps timestamps
    }

    lesson_attachments {
        bigint id PK
        bigint lesson_id FK
        string name
        string path
        string mime_type
        unsigned_bigint size
        timestamps timestamps
    }

    quizzes {
        bigint id PK
        bigint lesson_id FK,UK
        text instructions "nullable"
        unsigned_int time_limit_minutes "nullable"
        unsigned_int max_attempts "nullable = unlimited"
        unsigned_tinyint passing_score "persen 0-100"
        boolean shuffle_questions
        boolean show_answers
        boolean is_required
        timestamps timestamps
    }

    questions {
        bigint id PK
        bigint quiz_id FK
        string type "single_choice|multiple_choice|true_false|short_answer"
        text body
        text explanation "nullable"
        unsigned_int points
        unsigned_int position
        timestamps timestamps
    }

    question_options {
        bigint id PK
        bigint question_id FK
        text body
        boolean is_correct
        unsigned_int position
        timestamps timestamps
    }

    quiz_attempts {
        bigint id PK
        bigint quiz_id FK
        bigint user_id FK
        unsigned_int attempt_number
        string status "in_progress|submitted|expired"
        timestamp started_at
        timestamp expires_at "nullable"
        timestamp submitted_at "nullable"
        decimal score "nullable"
        decimal max_score "nullable"
        decimal percentage "nullable"
        boolean is_passed "nullable"
        timestamps timestamps
    }

    quiz_answers {
        bigint id PK
        bigint quiz_attempt_id FK
        bigint question_id FK
        json selected_option_ids "nullable"
        text text_answer "nullable"
        boolean is_correct "nullable"
        decimal points_awarded "nullable"
        timestamps timestamps
    }

    assignments {
        bigint id PK
        bigint lesson_id FK,UK
        longtext instructions
        timestamp due_at "nullable"
        unsigned_int max_score
        string submission_type "file|text|both"
        json allowed_extensions "nullable"
        unsigned_int max_file_size_kb
        boolean allow_late
        timestamps timestamps
    }

    assignment_submissions {
        bigint id PK
        bigint assignment_id FK
        bigint user_id FK
        longtext text_content "nullable"
        string file_path "nullable"
        string file_name "nullable"
        string status "submitted|graded|returned"
        boolean is_late
        timestamp submitted_at
        decimal score "nullable"
        text feedback "nullable"
        bigint graded_by FK "nullable -> users"
        timestamp graded_at "nullable"
        timestamps timestamps
    }

    enrollments {
        bigint id PK
        bigint user_id FK
        bigint course_id FK
        string status "active|completed|dropped"
        unsigned_tinyint progress_percent
        bigint last_lesson_id FK "nullable -> lessons"
        bigint enrolled_by FK "nullable -> users"
        timestamp enrolled_at
        timestamp completed_at "nullable"
        timestamps timestamps
    }

    lesson_completions {
        bigint id PK
        bigint user_id FK
        bigint lesson_id FK
        timestamp completed_at
    }

    announcements {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        string title
        longtext body
        boolean is_pinned
        timestamps timestamps
    }

    comments {
        bigint id PK
        bigint lesson_id FK
        bigint user_id FK
        bigint parent_id FK "nullable -> comments"
        text body
        boolean is_pinned
        timestamps timestamps
        timestamp deleted_at "soft delete"
    }

    course_reviews {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        unsigned_tinyint rating "1-5"
        text body "nullable"
        timestamps timestamps
    }

    certificates {
        bigint id PK
        bigint enrollment_id FK,UK
        bigint user_id FK
        bigint course_id FK
        string code UK
        string file_path "nullable"
        timestamp issued_at
        timestamps timestamps
    }
```

Tabel bawaan Laravel yang tetap dipakai: `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, `passkeys`, dan **`notifications`** (dibuat via `php artisan make:notifications-table`).

## 2. Kardinalitas Ringkas

| Relasi                     | Tipe      | Keterangan                                                                     |
| -------------------------- | --------- | ------------------------------------------------------------------------------ |
| User (instructor) → Course | 1 : N     | `courses.instructor_id`                                                        |
| User ↔ Course (student)    | N : M     | via `enrollments` (pivot berdata)                                              |
| Course → Section → Lesson  | 1 : N : N | `lessons.course_id` disimpan juga (denormalisasi) untuk query progres cepat    |
| Lesson → Quiz / Assignment | 1 : 0..1  | hanya jika `lessons.type` = `quiz` / `assignment`                              |
| Quiz → Question → Option   | 1 : N : N | `short_answer` memakai `question_options` sebagai daftar jawaban yang diterima |
| User ↔ Lesson              | N : M     | via `lesson_completions`                                                       |
| Enrollment → Certificate   | 1 : 0..1  |                                                                                |
| Comment → Comment          | 1 : N     | self reference 1 level (`parent_id`)                                           |

## 3. Data Dictionary

### 3.1 `users` (modifikasi tabel existing)

Kolom baru via migration `add_lms_columns_to_users_table`:

| Kolom       | Tipe       | Null | Default   | Keterangan                        |
| ----------- | ---------- | ---- | --------- | --------------------------------- |
| role        | string(20) | no   | `student` | Cast ke enum `App\Enums\UserRole` |
| avatar_path | string     | yes  |           | Disk `public`                     |
| phone       | string(20) | yes  |           |                                   |
| bio         | text       | yes  |           |                                   |
| is_active   | boolean    | no   | true      | User nonaktif ditolak saat login  |

Index: `role`.

### 3.2 `courses`

| Kolom               | Tipe                   | Null | Default    | Keterangan                    |
| ------------------- | ---------------------- | ---- | ---------- | ----------------------------- |
| instructor_id       | foreignId → users      | no   |            | `restrictOnDelete`            |
| category_id         | foreignId → categories | yes  |            | `nullOnDelete`                |
| title               | string                 | no   |            |                               |
| slug                | string                 | no   |            | unique, dipakai di URL        |
| summary             | string(300)            | yes  |            | Teks pendek di kartu katalog  |
| description         | longText               | yes  |            | HTML dari rich text editor    |
| thumbnail_path      | string                 | yes  |            | Disk `public`                 |
| level               | string(20)             | no   | `beginner` | Enum `CourseLevel`            |
| language            | string(10)             | no   | `id`       |                               |
| status              | string(20)             | no   | `draft`    | Enum `CourseStatus`           |
| visibility          | string(20)             | no   | `public`   | Enum `CourseVisibility`       |
| enroll_code         | string(8)              | no   |            | unique, uppercase alfanumerik |
| is_sequential       | boolean                | no   | false      | Wajib urut                    |
| max_students        | unsignedInteger        | yes  |            | null = tak terbatas           |
| starts_at / ends_at | timestamp              | yes  |            |                               |
| published_at        | timestamp              | yes  |            | Diisi saat pertama publish    |
| deleted_at          | timestamp              | yes  |            | SoftDeletes                   |

Index: `(status, visibility)`, `instructor_id`, `category_id`.

### 3.3 `sections`

| Kolom       | Tipe                         | Keterangan                            |
| ----------- | ---------------------------- | ------------------------------------- |
| course_id   | foreignId, `cascadeOnDelete` |                                       |
| title       | string                       |                                       |
| description | text null                    |                                       |
| position    | unsignedInteger              | Urutan, index `(course_id, position)` |

### 3.4 `lessons`

| Kolom            | Tipe                         | Keterangan                                        |
| ---------------- | ---------------------------- | ------------------------------------------------- |
| course_id        | foreignId, `cascadeOnDelete` | Denormalisasi                                     |
| section_id       | foreignId, `cascadeOnDelete` |                                                   |
| title            | string                       |                                                   |
| type             | string(20)                   | Enum `LessonType`                                 |
| content          | longText null                | HTML; untuk tipe `text`, atau pengantar tipe lain |
| video_provider   | string(20) null              | Enum `VideoProvider`                              |
| video_url        | string null                  | URL YouTube/Vimeo                                 |
| video_path       | string null                  | File upload (disk privat)                         |
| duration_minutes | unsignedInteger null         | Estimasi durasi                                   |
| is_preview       | boolean default false        |                                                   |
| position         | unsignedInteger              | index `(section_id, position)`                    |
| available_at     | timestamp null               | Jadwal rilis                                      |

### 3.5 `lesson_attachments`

`lesson_id` (cascade), `name`, `path` (disk privat `local`), `mime_type`, `size` (byte).

### 3.6 `quizzes`

| Kolom              | Tipe                      | Default | Keterangan                     |
| ------------------ | ------------------------- | ------- | ------------------------------ |
| lesson_id          | foreignId unique, cascade |         |                                |
| instructions       | text null                 |         |                                |
| time_limit_minutes | unsignedInteger null      |         | null = tanpa batas waktu       |
| max_attempts       | unsignedInteger null      |         | null = tak terbatas            |
| passing_score      | unsignedTinyInteger       | 70      | Persen                         |
| shuffle_questions  | boolean                   | false   |                                |
| show_answers       | boolean                   | true    | Tampilkan kunci setelah submit |
| is_required        | boolean                   | true    | Wajib lulus untuk sertifikat   |

### 3.7 `questions` & `question_options`

`questions`: `quiz_id` (cascade), `type` (enum `QuestionType`), `body` (text/HTML), `explanation`, `points` (default 1), `position`.

`question_options`: `question_id` (cascade), `body`, `is_correct`, `position`.

Validasi per tipe:

| Tipe            | Aturan Opsi                                                        |
| --------------- | ------------------------------------------------------------------ |
| single_choice   | ≥ 2 opsi, tepat 1 benar                                            |
| multiple_choice | ≥ 2 opsi, ≥ 1 benar; skor penuh hanya jika semua pilihan tepat     |
| true_false      | otomatis 2 opsi (Benar/Salah), 1 benar                             |
| short_answer    | ≥ 1 opsi, semua `is_correct = true` (daftar jawaban yang diterima) |

### 3.8 `quiz_attempts` & `quiz_answers`

`quiz_attempts`: unique `(quiz_id, user_id, attempt_number)`; index `(user_id, quiz_id)`. `expires_at = started_at + time_limit_minutes`.

`quiz_answers`: unique `(quiz_attempt_id, question_id)`; `selected_option_ids` cast `array`.

### 3.9 `assignments` & `assignment_submissions`

`assignments`: `lesson_id` unique cascade; `max_score` default 100; `allowed_extensions` cast `array` (contoh `["pdf","docx","zip"]`); `max_file_size_kb` default 10240.

`assignment_submissions`: unique `(assignment_id, user_id)` (1 submission aktif, resubmit menimpa); `graded_by` → users `nullOnDelete`; status enum `SubmissionStatus`.

### 3.10 `enrollments`

| Kolom            | Tipe                                     | Keterangan                |
| ---------------- | ---------------------------------------- | ------------------------- |
| user_id          | foreignId cascade                        |                           |
| course_id        | foreignId cascade                        |                           |
| status           | string(20)                               | Enum `EnrollmentStatus`   |
| progress_percent | unsignedTinyInteger default 0            | Cache hasil hitung        |
| last_lesson_id   | foreignId null → lessons, `nullOnDelete` | Untuk "Lanjutkan belajar" |
| enrolled_by      | foreignId null → users, `nullOnDelete`   | Null = self-enroll        |
| enrolled_at      | timestamp                                |                           |
| completed_at     | timestamp null                           |                           |

Unique `(user_id, course_id)`; index `(course_id, status)`.

### 3.11 `lesson_completions`

`user_id` cascade, `lesson_id` cascade, `completed_at`. Unique `(user_id, lesson_id)`. Tanpa `timestamps()`.

### 3.12 `announcements`, `comments`, `course_reviews`, `certificates`

- `announcements`: `course_id` cascade, `user_id` (pembuat), `title`, `body`, `is_pinned`.
- `comments`: `lesson_id` cascade, `user_id` cascade, `parent_id` → comments cascade, `body`, `is_pinned`, SoftDeletes. Index `(lesson_id, parent_id)`.
- `course_reviews`: unique `(course_id, user_id)`, `rating` 1–5.
- `certificates`: `enrollment_id` unique, `code` unique, `file_path` (disk privat), `issued_at`.

## 4. Enum (PHP Backed Enum di `app/Enums`)

| Enum                | Case (TitleCase) → value                                                     |
| ------------------- | ---------------------------------------------------------------------------- |
| `UserRole`          | `Admin`→`admin`, `Instructor`→`instructor`, `Student`→`student`              |
| `CourseStatus`      | `Draft`, `Published`, `Archived`                                             |
| `CourseVisibility`  | `Public`, `Private`                                                          |
| `CourseLevel`       | `Beginner`, `Intermediate`, `Advanced`                                       |
| `LessonType`        | `Video`, `Text`, `File`, `Quiz`, `Assignment`                                |
| `VideoProvider`     | `Youtube`, `Vimeo`, `Upload`                                                 |
| `QuestionType`      | `SingleChoice`→`single_choice`, `MultipleChoice`, `TrueFalse`, `ShortAnswer` |
| `QuizAttemptStatus` | `InProgress`→`in_progress`, `Submitted`, `Expired`                           |
| `SubmissionType`    | `File`, `Text`, `Both`                                                       |
| `SubmissionStatus`  | `Submitted`, `Graded`, `Returned`                                            |
| `EnrollmentStatus`  | `Active`, `Completed`, `Dropped`                                             |

Setiap enum disarankan punya method `label(): string` (teks Bahasa Indonesia untuk UI).

## 5. Urutan Migration

Urutan dibuat agar foreign key valid:

1. `add_lms_columns_to_users_table`
2. `create_categories_table`
3. `create_courses_table`
4. `create_sections_table`
5. `create_lessons_table`
6. `create_lesson_attachments_table`
7. `create_quizzes_table`
8. `create_questions_table`
9. `create_question_options_table`
10. `create_quiz_attempts_table`
11. `create_quiz_answers_table`
12. `create_assignments_table`
13. `create_assignment_submissions_table`
14. `create_enrollments_table` (setelah lessons karena `last_lesson_id`)
15. `create_lesson_completions_table`
16. `create_announcements_table`
17. `create_comments_table`
18. `create_course_reviews_table`
19. `create_certificates_table`
20. `create_notifications_table` (`php artisan make:notifications-table`)

## 6. Model & Relasi Eloquent

| Model                  | Relasi                                                                                                                                                                                                                                                                |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `User`                 | `taughtCourses(): HasMany<Course>`, `enrollments(): HasMany`, `enrolledCourses(): BelongsToMany<Course>` (using `enrollments`, `withPivot`), `lessonCompletions(): HasMany`, `quizAttempts(): HasMany`, `submissions(): HasMany`, `certificates(): HasMany`           |
| `Category`             | `courses(): HasMany`                                                                                                                                                                                                                                                  |
| `Course`               | `instructor(): BelongsTo<User>`, `category(): BelongsTo`, `sections(): HasMany` (ordered by position), `lessons(): HasMany`, `enrollments(): HasMany`, `students(): BelongsToMany<User>`, `announcements(): HasMany`, `reviews(): HasMany`, `certificates(): HasMany` |
| `Section`              | `course(): BelongsTo`, `lessons(): HasMany` (ordered)                                                                                                                                                                                                                 |
| `Lesson`               | `course()`, `section()`, `attachments(): HasMany`, `quiz(): HasOne`, `assignment(): HasOne`, `completions(): HasMany`, `comments(): HasMany`                                                                                                                          |
| `Quiz`                 | `lesson()`, `questions(): HasMany`, `attempts(): HasMany`                                                                                                                                                                                                             |
| `Question`             | `quiz()`, `options(): HasMany`                                                                                                                                                                                                                                        |
| `QuizAttempt`          | `quiz()`, `user()`, `answers(): HasMany`                                                                                                                                                                                                                              |
| `Assignment`           | `lesson()`, `submissions(): HasMany`                                                                                                                                                                                                                                  |
| `AssignmentSubmission` | `assignment()`, `user()`, `grader(): BelongsTo<User>`                                                                                                                                                                                                                 |
| `Enrollment`           | `user()`, `course()`, `lastLesson(): BelongsTo<Lesson>`, `certificate(): HasOne`                                                                                                                                                                                      |
| `Comment`              | `lesson()`, `user()`, `parent()`, `replies(): HasMany`                                                                                                                                                                                                                |

Setiap model dibuat dengan factory (+ state, mis. `Course::factory()->published()`, `User::factory()->instructor()`), dan seeder demo (`LmsDemoSeeder`).
