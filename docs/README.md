# Dokumentasi LMS (Learning Management System)

Dokumentasi perencanaan untuk membangun aplikasi LMS di atas project ini (Laravel 13 + Inertia v3 + React 19 + shadcn/ui).

| No  | Dokumen                                 | Isi                                                                                 |
| --- | --------------------------------------- | ----------------------------------------------------------------------------------- |
| 01  | [PRD](01-prd.md)                        | Latar belakang, tujuan, persona, scope, fitur, user story, acceptance criteria, NFR |
| 02  | [ERD & Data Dictionary](02-erd.md)      | Diagram relasi entitas (Mermaid), detail tabel, enum, index                         |
| 03  | [Arsitektur Teknis](03-architecture.md) | Stack, struktur folder, role & otorisasi, routing, controller, storage, queue       |
| 04  | [UI/UX & Komponen shadcn](04-ui-ux.md)  | Sitemap, layout, daftar halaman, pemetaan komponen shadcn/ui                        |
| 05  | [User Flow](05-user-flows.md)           | Alur utama per role (Mermaid flowchart & sequence)                                  |
| 06  | [Roadmap Implementasi](06-roadmap.md)   | Fase pengerjaan, checklist, strategi testing, definition of done                    |

## Ringkasan Singkat

- **Role:** Admin, Instructor (Pengajar), Student (Siswa).
- **Inti:** Kursus → Section (Bab) → Lesson (Materi: video / teks / file / kuis).
- **Penilaian:** Kuis (pilihan ganda, benar/salah, isian singkat) dan Tugas (upload file / teks).
- **Progress:** Tracking penyelesaian materi, skor, dan sertifikat saat kursus selesai.
- **Interaksi:** Pengumuman, diskusi per materi, ulasan kursus, notifikasi.

## Catatan Stack Project Saat Ini

| Item       | Versi / Status                                                                     |
| ---------- | ---------------------------------------------------------------------------------- |
| Laravel    | 13.x (`laravel/framework ^13.17`)                                                  |
| Inertia    | v3 (`inertiajs/inertia-laravel ^3.0`, `@inertiajs/react ^3.0`)                     |
| React      | 19.2 + React Compiler                                                              |
| Auth       | Laravel Fortify (login, register, 2FA, passkeys sudah tersedia)                    |
| Routing FE | Laravel Wayfinder (`@/actions`, `@/routes`)                                        |
| UI         | shadcn/ui style `new-york`, base color `neutral`, Tailwind v4, icon `lucide-react` |
| Test       | Pest 5                                                                             |
| DB default | SQLite (disarankan MySQL/PostgreSQL untuk production)                              |
| Queue      | `database`                                                                         |
