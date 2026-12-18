# 04 — UI/UX & Komponen shadcn/ui

## 1. Prinsip Desain

- Memakai **shadcn/ui** (`style: new-york`, `baseColor: neutral`, CSS variables) yang sudah dikonfigurasi di `components.json`. Komponen disimpan di `resources/js/components/ui`.
- Ikon: `lucide-react`. Toast: `sonner` (sudah terpasang).
- Layout utama memakai sidebar existing (`app-sidebar.tsx`, `AppSidebarLayout`); menu sidebar berbeda per role.
- Dark mode memakai fitur appearance yang sudah ada.
- Mobile-first: sidebar menjadi `Sheet`, tabel menjadi kartu/scroll horizontal di layar kecil.
- Setiap state kosong memakai komponen empty state (ikon + teks + CTA); setiap deferred prop memakai `Skeleton`.

## 2. Komponen shadcn

### 2.1 Sudah Tersedia

`alert`, `avatar`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `collapsible`, `dialog`, `dropdown-menu`, `input`, `input-otp`, `label`, `navigation-menu`, `select`, `separator`, `sheet`, `sidebar`, `skeleton`, `sonner`, `spinner`, `toggle`, `toggle-group`, `tooltip`.

### 2.2 Perlu Ditambahkan

Ditambahkan dengan CLI (akan menambah dependency `@radix-ui/*` — **perlu persetujuan** sesuai aturan project):

```bash
npx shadcn@latest add table tabs textarea progress radio-group accordion alert-dialog \
  popover command calendar scroll-area switch pagination hover-card slider empty \
  field input-group chart
```

| Komponen               | Dipakai untuk                                                       |
| ---------------------- | ------------------------------------------------------------------- |
| `table`                | Daftar user, kursus admin, siswa, submission, gradebook             |
| `tabs`                 | Detail kursus (Ringkasan/Kurikulum/Ulasan), halaman kelola kursus   |
| `textarea`             | Deskripsi, feedback nilai, komentar, jawaban teks                   |
| `progress`             | Progres kursus, timer kuis                                          |
| `radio-group`          | Soal single choice / true-false                                     |
| `accordion`            | Kurikulum (section → lesson) di detail kursus & sidebar player      |
| `alert-dialog`         | Konfirmasi hapus, submit kuis, keluarkan siswa                      |
| `popover` + `calendar` | Date-time picker (deadline, jadwal kursus)                          |
| `command`              | Combobox pencarian siswa saat enroll manual, pilih kategori         |
| `scroll-area`          | Sidebar daftar materi, panel diskusi                                |
| `switch`               | Toggle `is_preview`, `shuffle_questions`, `allow_late`, `is_active` |
| `pagination`           | Pagination tabel                                                    |
| `hover-card`           | Info singkat instructor                                             |
| `slider`               | Passing score (opsional)                                            |
| `empty`                | Empty state                                                         |
| `field`, `input-group` | Susunan form (label, deskripsi, error)                              |
| `chart`                | Grafik dashboard (membutuhkan `recharts`)                           |

### 2.3 Library Pendukung (butuh persetujuan)

| Kebutuhan                  | Rekomendasi                                                                                        |
| -------------------------- | -------------------------------------------------------------------------------------------------- |
| Rich text editor           | Tiptap (`@tiptap/react`, `@tiptap/starter-kit`) dibungkus komponen `RichTextEditor` bergaya shadcn |
| Drag-and-drop kurikulum    | `@dnd-kit/core`, `@dnd-kit/sortable`                                                               |
| Upload file dengan progres | Bawaan Inertia (`progress` dari `<Form>`/`useForm`) — tidak perlu library                          |
| Format tanggal             | `Intl.DateTimeFormat('id-ID')` bawaan browser                                                      |

## 3. Komponen Domain (`resources/js/components/lms`)

| Komponen                             | Deskripsi                                                                                      | Komponen shadcn yang dipakai                             |
| ------------------------------------ | ---------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| `CourseCard`                         | Kartu kursus di katalog & "Kursus Saya" (thumbnail, judul, instructor, level, rating, progres) | Card, Badge, Avatar, Progress                            |
| `CourseStatusBadge`                  | Badge status draft/published/archived                                                          | Badge                                                    |
| `CurriculumAccordion`                | Daftar section & lesson read-only dengan ikon tipe & status kunci/selesai                      | Accordion, Badge                                         |
| `CurriculumEditor`                   | Editor section/lesson dengan drag-and-drop, tambah/edit/hapus                                  | Card, Button, DropdownMenu, Dialog, AlertDialog          |
| `LessonTypeIcon`                     | Ikon per tipe lesson (`PlayCircle`, `FileText`, `Paperclip`, `ListChecks`, `ClipboardList`)    | —                                                        |
| `LessonPlayer`                       | Render konten sesuai tipe (embed video, HTML, daftar file)                                     | Card, Button                                             |
| `LearnSidebar`                       | Sidebar course player (progres + kurikulum)                                                    | Sidebar, ScrollArea, Progress                            |
| `QuizRunner`                         | Pengerjaan kuis: navigasi soal, timer, autosave, submit                                        | Card, RadioGroup, Checkbox, Input, Progress, AlertDialog |
| `QuizTimer`                          | Hitung mundur dari `expires_at` server                                                         | Badge                                                    |
| `QuizResult`                         | Skor, status lulus, review jawaban                                                             | Card, Badge, Alert                                       |
| `QuestionForm`                       | Form soal + opsi dinamis per tipe                                                              | Select, Input, Textarea, Checkbox, Switch, Button        |
| `AssignmentPanel`                    | Instruksi tugas, deadline, status, form submission                                             | Card, Badge, Textarea, Input(file), Alert                |
| `GradeSubmissionDialog`              | Form nilai + feedback                                                                          | Dialog, Input, Textarea                                  |
| `DiscussionThread`                   | Komentar + balasan                                                                             | Avatar, Textarea, Button, DropdownMenu                   |
| `RatingStars`                        | Input & tampilan rating                                                                        | Toggle                                                   |
| `NotificationBell`                   | Ikon lonceng + badge unread + dropdown                                                         | DropdownMenu, Badge, ScrollArea                          |
| `DataTable`                          | Tabel generik dengan search, filter, sort, pagination server-side                              | Table, Input, Select, Pagination                         |
| `StatCard`                           | Kartu statistik dashboard                                                                      | Card                                                     |
| `EmptyState`                         | State kosong                                                                                   | Empty                                                    |
| `DateTimePicker`                     | Pilih tanggal & jam                                                                            | Popover, Calendar, Input                                 |
| `RichTextEditor` / `RichTextContent` | Editor & renderer HTML                                                                         | (Tiptap) + Toggle, Separator                             |

## 4. Sitemap

```mermaid
flowchart TD
    Home["/ (Landing)"] --> Catalog["/courses (Katalog)"]
    Catalog --> Detail["/courses/{slug} (Detail Kursus)"]
    Home --> Auth["Login / Register"]
    Auth --> Dash["/dashboard"]

    Dash --> S["Student"]
    Dash --> I["Instructor"]
    Dash --> A["Admin"]

    S --> MyC["/my-courses"]
    MyC --> Learn["/learn/{slug}/lessons/{id}"]
    Learn --> Quiz["/quiz-attempts/{id}"]
    S --> MyCert["/my-certificates"]

    I --> IC["/instructor/courses"]
    IC --> ICE["/instructor/courses/{id}/edit"]
    ICE --> Cur["Kurikulum"]
    ICE --> Stu["Siswa"]
    ICE --> Ann["Pengumuman"]
    ICE --> Grd["Gradebook"]
    Cur --> LE["Edit Lesson / Kuis / Tugas"]
    LE --> Sub["Submissions"]

    A --> AU["/admin/users"]
    A --> ACat["/admin/categories"]
    A --> ACrs["/admin/courses"]
    A --> ARp["/admin/reports"]

    Dash --> Set["/settings (existing)"]
    Dash --> Notif["/notifications"]
```

## 5. Navigasi Sidebar per Role

| Admin                        | Instructor                   | Student                     |
| ---------------------------- | ---------------------------- | --------------------------- |
| Dashboard (`LayoutGrid`)     | Dashboard (`LayoutGrid`)     | Dashboard (`LayoutGrid`)    |
| Kategori (`Tags`)            | Kursus Saya (`BookOpen`)     | Kursus Saya (`BookOpen`)    |
| Semua Kursus (`BookOpen`)    | Siswa (`Users`)              | Jelajahi Kursus (`Compass`) |
| Siswa (`Users`)              | Penilaian (`ClipboardCheck`) | Sertifikat (`Award`)        |
| Penilaian (`ClipboardCheck`) | Jelajahi Kursus (`Compass`)  |                             |
| Jelajahi Kursus (`Compass`)  |                              |                             |
| Pengguna, Laporan (rencana)  |                              |                             |

Menu "Siswa" mengarah ke `instructor.students.index` untuk kedua role; isinya otomatis dibatasi sesuai role (lihat 03-architecture §5.3).

Item dibangun dari `auth.user.role` (shared props) dan memakai tipe `NavItem` yang sudah ada di `resources/js/types/navigation.ts`, dengan `href` dari Wayfinder.

## 6. Daftar Halaman (`resources/js/pages`)

### 6.1 Publik

| Halaman               | File                                   | Isi Utama                                                                                                                                                                                               |
| --------------------- | -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Landing               | `welcome.tsx` (existing, dimodifikasi) | Hero, kategori populer, kursus terbaru, CTA daftar                                                                                                                                                      |
| Katalog               | `catalog/index.tsx`                    | Search (`Input`), filter kategori & level (`Select`/`ToggleGroup`), grid `CourseCard`, infinite scroll                                                                                                  |
| Detail kursus         | `catalog/show.tsx`                     | Header (judul, instructor, rating, jumlah siswa), `Tabs`: Ringkasan / Kurikulum (`CurriculumAccordion`, preview) / Ulasan; kartu CTA sticky "Daftar" / "Masukkan Kode" (`Dialog`) / "Lanjutkan Belajar" |
| Verifikasi sertifikat | `certificates/verify.tsx`              | Status valid, nama, kursus, tanggal                                                                                                                                                                     |

### 6.2 Student

| Halaman           | File                                                          | Isi Utama                                                                                                                                         |
| ----------------- | ------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard         | `dashboard.tsx` → `components/dashboard/student-overview.tsx` | `StatCard` (kursus berjalan, lesson selesai, rata-rata nilai kuis, deadline), bar chart aktivitas 30 hari, deadline terdekat, "Lanjutkan belajar" |
| Kursus saya       | `student/courses/index.tsx`                                   | `Tabs` (Aktif/Selesai), grid `CourseCard` dengan `Progress`                                                                                       |
| Course player     | `learn/lesson.tsx` (layout `learn-layout`)                    | `LearnSidebar` kiri, konten `LessonPlayer`, tombol Sebelumnya/Berikutnya, "Tandai Selesai", `Tabs` bawah: Lampiran / Diskusi / Pengumuman         |
| Kuis — intro      | bagian `learn/lesson.tsx` (tipe quiz)                         | Info kuis, riwayat attempt (`Table`), tombol mulai                                                                                                |
| Kuis — pengerjaan | `learn/quiz-attempt.tsx`                                      | `QuizRunner`: navigasi nomor soal, `QuizTimer`, `AlertDialog` konfirmasi submit                                                                   |
| Kuis — hasil      | `learn/quiz-result.tsx`                                       | `QuizResult`                                                                                                                                      |
| Tugas             | bagian `learn/lesson.tsx` (tipe assignment)                   | `AssignmentPanel`                                                                                                                                 |
| Sertifikat saya   | `student/certificates/index.tsx`                              | Daftar kartu sertifikat + unduh                                                                                                                   |

### 6.3 Instructor

| Halaman              | File                                                           | Isi Utama                                                                                                                                                               |
| -------------------- | -------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard            | `dashboard.tsx` → `components/dashboard/teaching-overview.tsx` | StatCard (siswa, enrollment baru vs 30 hari sebelumnya, kursus terbit, rating), area chart enrollment (7/30/90 hari), top kursus, submission menunggu dinilai           |
| Siswa (semua kursus) | `instructor/students/index.tsx`                                | `DataTable` student di kursus milik sendiri: jumlah kursus, kursus selesai, rata-rata progres (`Progress`), aktivitas terakhir; search + filter kursus (`OptionSelect`) |
| Detail siswa         | `instructor/students/show.tsx`                                 | Header profil, `StatCard` (kursus, selesai, rata-rata progres, lesson selesai), tabel progres per kursus + tautan ke gradebook                                          |
| Daftar kursus        | `instructor/courses/index.tsx`                                 | `DataTable` + `CourseStatusBadge`, tombol "Buat Kursus"                                                                                                                 |
| Buat/edit kursus     | `instructor/courses/create.tsx`, `edit.tsx`                    | Form: judul, kategori (`Select`), level, visibilitas, thumbnail (input file + preview), deskripsi (`RichTextEditor`), `Switch` sequential, `DateTimePicker`             |
| Layout kelola kursus | `layouts/instructor/course-layout.tsx`                         | Header kursus + nav tab: Info / Kurikulum / Siswa / Pengumuman / Gradebook; tombol Publish                                                                              |
| Kurikulum            | `instructor/courses/curriculum.tsx`                            | `CurriculumEditor`                                                                                                                                                      |
| Edit lesson          | `instructor/lessons/edit.tsx`                                  | Form per tipe; lampiran (upload list); untuk kuis: pengaturan + daftar soal (`QuestionForm` dalam `Dialog`); untuk tugas: pengaturan tugas                              |
| Siswa                | `instructor/courses/students.tsx`                              | `DataTable` siswa (progres, status, tanggal daftar), tambah siswa (`Command` combobox), tampilkan/regenerate enroll code                                                |
| Submissions          | `instructor/submissions/index.tsx`                             | `Tabs` filter status, `DataTable`, `GradeSubmissionDialog`                                                                                                              |
| Pengumuman           | `instructor/announcements/index.tsx`                           | Daftar + form `Dialog`                                                                                                                                                  |
| Gradebook            | `instructor/courses/gradebook.tsx`                             | `Table` matriks siswa × penilaian (sticky kolom nama), tombol Export CSV                                                                                                |

### 6.4 Admin

| Halaman   | File                                                    | Isi Utama                                                                                                                          |
| --------- | ------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard | `dashboard.tsx` (view `teaching`, cakupan semua kursus) | Sama dengan dashboard instructor, tetapi dihitung dari seluruh kursus di platform                                                  |
| Siswa     | `instructor/students/index.tsx`, `show.tsx`             | Halaman yang sama dengan instructor, tetapi menampilkan **semua** student (termasuk yang belum enroll) dan progres di semua kursus |
| Users     | `admin/users/index.tsx`, `create.tsx`, `edit.tsx`       | `DataTable` (search, filter role/status), form user, `Switch` aktif                                                                |
| Kategori  | `admin/categories/index.tsx`                            | `Table` + `Dialog` form                                                                                                            |
| Kursus    | `admin/courses/index.tsx`                               | `DataTable` semua kursus + filter status/instructor                                                                                |
| Laporan   | `admin/reports/index.tsx`                               | Chart & tabel ringkasan                                                                                                            |

### 6.5 Bersama

| Halaman    | File                                                                 |
| ---------- | -------------------------------------------------------------------- |
| Notifikasi | `notifications/index.tsx`                                            |
| Settings   | `settings/*` (existing — tambah field avatar, phone, bio di profile) |

## 7. Wireframe (ASCII)

### 7.1 Course Player

```
┌───────────────────────────────────────────────────────────────────────┐
│ ← Kembali   Dasar Pemrograman Web              [Progress ███░░ 60%]    │
├──────────────────────┬────────────────────────────────────────────────┤
│ Bab 1: Pengenalan    │  Lesson 3 — HTML Dasar                          │
│  ✓ ▶ Apa itu Web     │  ┌──────────────────────────────────────────┐  │
│  ✓ 📄 Sejarah        │  │                                          │  │
│  ● ▶ HTML Dasar      │  │            [ Video / Konten ]            │  │
│ Bab 2: CSS           │  │                                          │  │
│  🔒 ▶ Selector       │  └──────────────────────────────────────────┘  │
│  🔒 ☑ Kuis CSS       │  [‹ Sebelumnya]   [✓ Tandai Selesai]  [Berikutnya ›] │
│                      │  ┌ Lampiran │ Diskusi (12) │ Pengumuman ┐      │
│                      │  │ ...                                  │      │
└──────────────────────┴────────────────────────────────────────────────┘
```

### 7.2 Pengerjaan Kuis

```
┌────────────────────────────────────────────────────────────────┐
│ Kuis CSS Dasar                               ⏱ 08:42  [Submit]  │
│ Soal 3 dari 10   [██████░░░░░░░]                                │
├────────────────────────────────────────────────────────────────┤
│ Properti CSS untuk mengubah warna teks adalah...                │
│  ( ) background-color                                           │
│  (•) color                                                      │
│  ( ) font-color                                                 │
│  ( ) text-color                                                 │
├────────────────────────────────────────────────────────────────┤
│ [1][2][3][4][5][6][7][8][9][10]      [‹ Sebelumnya] [Berikutnya ›] │
└────────────────────────────────────────────────────────────────┘
```

### 7.3 Editor Kurikulum (Instructor)

```
┌────────────────────────────────────────────────────────────────┐
│ Kurikulum                                     [+ Tambah Bab]    │
├────────────────────────────────────────────────────────────────┤
│ ⋮⋮ Bab 1: Pengenalan                              [✎] [⋯]       │
│    ⋮⋮ ▶  Apa itu Web          Video   Preview     [✎] [🗑]       │
│    ⋮⋮ 📄 Sejarah Internet     Teks                [✎] [🗑]       │
│    [+ Tambah Materi ▾]  (Video / Teks / File / Kuis / Tugas)    │
│ ⋮⋮ Bab 2: CSS                                     [✎] [⋯]       │
└────────────────────────────────────────────────────────────────┘
```

## 8. Pola Interaksi

| Situasi                          | Pola                                                        |
| -------------------------------- | ----------------------------------------------------------- |
| Sukses simpan                    | Redirect + flash → `toast.success()`                        |
| Error validasi                   | Pesan di bawah field (`InputError` existing / `FieldError`) |
| Hapus data                       | `AlertDialog` konfirmasi, tombol `variant="destructive"`    |
| Aksi cepat (tandai selesai, pin) | Optimistic update Inertia v3                                |
| Data berat                       | Deferred props + `Skeleton`                                 |
| Upload                           | Progress bar dari `progress` form Inertia                   |
| Proses (submit)                  | Tombol `disabled` + `Spinner` saat `processing`             |

## 9. Konvensi Penamaan File Frontend

- File & folder: `kebab-case.tsx` (mengikuti existing, mis. `app-sidebar.tsx`).
- Komponen: `PascalCase` export.
- Tipe domain di `resources/js/types/lms.ts`, di-export ulang dari `types/index.ts`.
- Semua URL dari Wayfinder: `import { show } from '@/routes/catalog'` atau `@/actions/App/Http/Controllers/...`.
