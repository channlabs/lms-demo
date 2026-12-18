# 05 — User Flow

## 1. Use Case Diagram (ringkas)

```mermaid
flowchart LR
    Guest((Guest))
    Student((Student))
    Instructor((Instructor))
    Admin((Admin))

    Guest --> UC1[Lihat katalog & detail kursus]
    Guest --> UC2[Registrasi / Login]

    Student --> UC3[Daftar kursus / pakai kode]
    Student --> UC4[Belajar materi & tandai selesai]
    Student --> UC5[Kerjakan kuis]
    Student --> UC6[Kumpulkan tugas]
    Student --> UC7[Diskusi & ulasan]
    Student --> UC8[Unduh sertifikat]

    Instructor --> UC9[Kelola kursus & kurikulum]
    Instructor --> UC10[Buat kuis & tugas]
    Instructor --> UC11[Nilai tugas]
    Instructor --> UC12[Kelola siswa & pengumuman]
    Instructor --> UC13[Lihat gradebook]

    Admin --> UC14[Kelola user & role]
    Admin --> UC15[Kelola kategori]
    Admin --> UC16[Lihat laporan]
    Admin -.-> UC9
```

## 2. Registrasi → Dashboard

```mermaid
flowchart TD
    A[Guest buka /register] --> B[Isi nama, email, password]
    B --> C{Valid?}
    C -- Tidak --> B
    C -- Ya --> D[User dibuat role=student]
    D --> E[Email verifikasi dikirim]
    E --> F[User klik link verifikasi]
    F --> G[/dashboard sesuai role/]
```

## 3. Instructor Membuat & Mempublikasikan Kursus

```mermaid
flowchart TD
    A[Instructor: Kursus Saya] --> B[Buat Kursus]
    B --> C[Isi info dasar + thumbnail]
    C --> D[Simpan sebagai draft]
    D --> E[Tab Kurikulum]
    E --> F[Tambah Bab]
    F --> G[Tambah Materi]
    G --> H{Tipe materi}
    H -- Video --> H1[URL YouTube/Vimeo atau upload]
    H -- Teks --> H2[Rich text editor]
    H -- File --> H3[Upload lampiran]
    H -- Kuis --> H4[Pengaturan kuis + tambah soal]
    H -- Tugas --> H5[Instruksi, deadline, nilai maks]
    H1 & H2 & H3 & H4 & H5 --> I{Masih ada materi?}
    I -- Ya --> G
    I -- Tidak --> J[Klik Publish]
    J --> K{Minimal 1 bab & 1 materi?}
    K -- Tidak --> L[Error: lengkapi kurikulum] --> E
    K -- Ya --> M[status=published, published_at=now]
    M --> N[Kursus tampil di katalog]
```

## 4. Student Enroll

```mermaid
flowchart TD
    A[Student buka detail kursus] --> B{Sudah terdaftar?}
    B -- Ya --> Z[Lanjutkan Belajar → course player]
    B -- Tidak --> C{Visibilitas}
    C -- Public --> D[Klik Daftar]
    C -- Private --> E[Masukkan enroll code]
    E --> F{Kode benar?}
    F -- Tidak --> G[Error validasi] --> E
    F -- Ya --> H
    D --> H{Kuota penuh?}
    H -- Ya --> I[Error: kuota penuh]
    H -- Tidak --> J[Enrollment active dibuat]
    J --> K[Notifikasi EnrolledInCourse]
    K --> Z
```

## 5. Belajar & Progres

```mermaid
sequenceDiagram
    actor S as Student
    participant FE as React (learn/lesson)
    participant C as LessonCompletionController
    participant A as MarkLessonComplete
    participant P as RecalculateCourseProgress
    participant Q as Queue

    S->>FE: Klik "Tandai Selesai"
    FE->>FE: Optimistic update (centang di sidebar)
    FE->>C: POST /lessons/{lesson}/complete
    C->>C: authorize (enrolled, tidak terkunci)
    C->>A: handle(user, lesson)
    A->>A: firstOrCreate lesson_completion
    A->>P: handle(enrollment)
    P->>P: hitung progress_percent
    alt progres 100% & kuis wajib lulus
        P->>P: status=completed, completed_at=now
        P-->>Q: event CourseCompleted
        Q-->>Q: GenerateCertificatePdf + CertificateIssued
    end
    C-->>FE: redirect back + flash
    FE-->>S: Toast + progress bar ter-update
```

## 6. Mengerjakan Kuis

```mermaid
sequenceDiagram
    actor S as Student
    participant FE as QuizRunner
    participant C as QuizAttemptController
    participant DB as Database

    S->>FE: Klik "Mulai Kuis"
    FE->>C: POST /quizzes/{quiz}/attempts
    C->>DB: cek enrollment & max_attempts
    alt ada attempt in_progress belum expired
        C-->>FE: redirect ke attempt tersebut
    else
        C->>DB: create attempt (started_at, expires_at)
        C-->>FE: redirect /quiz-attempts/{id}
    end
    FE->>C: GET attempt (soal TANPA kunci jawaban)
    loop setiap pindah soal
        FE->>C: PATCH answers (useHttp, autosave)
        C->>DB: upsert quiz_answers
    end
    alt Student klik Submit
        FE->>C: POST submit
    else Timer habis
        FE->>C: POST submit (otomatis)
    end
    C->>C: cek waktu (grace 30 detik)
    C->>DB: grading + simpan score, percentage, is_passed
    C-->>FE: redirect hasil kuis
    opt lulus
        C->>C: MarkLessonComplete
    end
```

## 7. Tugas: Submit → Nilai

```mermaid
flowchart TD
    A[Student buka lesson tugas] --> B{Deadline lewat?}
    B -- Ya & allow_late=false --> X[Form terkunci]
    B -- Tidak / allow_late --> C[Upload file / tulis jawaban]
    C --> D{Valid tipe & ukuran?}
    D -- Tidak --> C
    D -- Ya --> E[Submission tersimpan, is_late sesuai waktu]
    E --> F[Lesson ditandai selesai]
    E --> G[Notifikasi ke instructor]
    G --> H[Instructor buka Submissions]
    H --> I[Unduh / baca jawaban]
    I --> J[Isi skor ≤ max_score + feedback]
    J --> K[status=graded]
    K --> L[Notifikasi AssignmentGraded ke student]
    L --> M[Student lihat nilai & feedback]
    E -.->|boleh resubmit sebelum dinilai| C
```

## 8. Admin Mengelola User

```mermaid
flowchart TD
    A[Admin: Pengguna] --> B[Search / filter role]
    B --> C{Aksi}
    C -- Tambah --> D[Form user + pilih role] --> E[Simpan + email undangan]
    C -- Ubah role --> F[Select role] --> G[Simpan]
    C -- Nonaktifkan --> H[AlertDialog konfirmasi] --> I[is_active=false, sesi user diakhiri]
```

## 8a. Admin & Instructor Memantau Progres Siswa

```mermaid
flowchart TD
    A[Menu: Siswa] --> B{Role?}
    B -- Admin --> C[Semua student di platform<br/>progres dari semua kursus]
    B -- Instructor --> D[Student yang enroll di kursus miliknya<br/>progres hanya dari kursus miliknya]
    C --> E[Search nama/email, filter kursus]
    D --> E
    E --> F[Klik student]
    F --> G{Student dalam cakupan?}
    G -- Tidak --> H[404]
    G -- Ya --> I[Detail: statistik + progres per kursus]
    I --> J[Tombol Grades → gradebook kursus]
```

## 9. State Diagram

### 9.1 Kursus

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Published: publish (kurikulum lengkap)
    Published --> Draft: unpublish (tanpa siswa aktif)
    Published --> Archived: archive
    Archived --> Published: restore
    Draft --> [*]: hapus (tanpa siswa)
```

### 9.2 Enrollment

```mermaid
stateDiagram-v2
    [*] --> Active: enroll
    Active --> Completed: progres 100% & kuis wajib lulus
    Active --> Dropped: dikeluarkan / keluar
    Dropped --> Active: didaftarkan ulang
    Completed --> [*]
```

### 9.3 Quiz Attempt

```mermaid
stateDiagram-v2
    [*] --> InProgress: start
    InProgress --> Submitted: submit tepat waktu
    InProgress --> Expired: waktu habis (scheduler / submit telat)
    Submitted --> [*]
    Expired --> [*]
```

### 9.4 Submission

```mermaid
stateDiagram-v2
    [*] --> Submitted: submit
    Submitted --> Submitted: resubmit
    Submitted --> Graded: dinilai
    Graded --> Returned: dikembalikan untuk revisi
    Returned --> Submitted: resubmit
```
