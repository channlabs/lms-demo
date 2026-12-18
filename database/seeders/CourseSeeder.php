<?php

namespace Database\Seeders;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use App\Enums\LessonType;
use App\Enums\QuestionType;
use App\Enums\SubmissionType;
use App\Enums\VideoProvider;
use App\Models\Assignment;
use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CourseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed realistic Indonesian courses with sections, lessons, attachments, quizzes, and assignments.
     */
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'slug');
        $instructors = User::query()->pluck('id', 'email');

        foreach ($this->catalog() as $index => $data) {
            $isPublished = $data['status'] === CourseStatus::Published;
            $createdAt = now()->subDays(130 - $index * 4);

            $course = Course::factory()->create([
                'instructor_id' => $instructors[$data['instructor']],
                'category_id' => $categories[$data['category']],
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'summary' => $data['summary'],
                'description' => $data['description'],
                'level' => $data['level'],
                'language' => 'id',
                'status' => $data['status'],
                'visibility' => $data['visibility'],
                'enroll_code' => $data['enroll_code'] ?? Course::generateEnrollCode(),
                'is_sequential' => $data['is_sequential'] ?? false,
                'max_students' => $data['max_students'] ?? null,
                'starts_at' => isset($data['starts_in_days']) ? now()->addDays($data['starts_in_days'])->startOfDay() : null,
                'ends_at' => isset($data['ends_in_days']) ? now()->addDays($data['ends_in_days'])->endOfDay() : null,
                'published_at' => $isPublished ? $createdAt->copy()->addDays(3) : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $this->createCurriculum($course, $data['sections']);
        }
    }

    /**
     * @param  list<array{title: string, description: string, lessons: list<array<string, mixed>>}>  $sections
     */
    private function createCurriculum(Course $course, array $sections): void
    {
        foreach ($sections as $sectionIndex => $sectionData) {
            $section = Section::factory()->for($course)->create([
                'title' => $sectionData['title'],
                'description' => $sectionData['description'],
                'position' => $sectionIndex + 1,
            ]);

            foreach ($sectionData['lessons'] as $lessonIndex => $lessonData) {
                $type = $lessonData['type'];

                $lesson = Lesson::factory()->for($section)->create([
                    'course_id' => $course->id,
                    'title' => $lessonData['title'],
                    'type' => $type,
                    'content' => $type === LessonType::Quiz ? null : $this->lessonContent($lessonData['title'], $type),
                    'video_provider' => $type === LessonType::Video ? VideoProvider::Youtube : null,
                    'video_url' => $type === LessonType::Video ? 'https://www.youtube.com/watch?v='.$lessonData['video'] : null,
                    'duration_minutes' => $lessonData['duration'],
                    'is_preview' => $sectionIndex === 0 && $lessonIndex === 0,
                    'position' => $lessonIndex + 1,
                ]);

                match ($type) {
                    LessonType::File => $this->createAttachment($lesson, $lessonData['file_name'], $lessonData['file_summary']),
                    LessonType::Quiz => $this->createQuiz($lesson, $lessonData['questions'], $lessonData['time_limit'] ?? null, $lessonData['max_attempts'] ?? null),
                    LessonType::Assignment => Assignment::factory()->for($lesson)->create([
                        'instructions' => $lessonData['instructions'],
                        'due_at' => now()->addDays($lessonData['due_in_days'])->setTime(23, 59),
                        'max_score' => 100,
                        'submission_type' => SubmissionType::Both,
                        'allow_late' => $lessonData['due_in_days'] < 0,
                    ]),
                    default => null,
                };
            }
        }
    }

    private function createAttachment(Lesson $lesson, string $fileName, string $summary): void
    {
        $path = 'lesson-attachments/'.Str::uuid().'-'.$fileName;
        $content = $this->minimalPdf($lesson->title, $summary);

        Storage::disk('local')->put($path, $content);

        LessonAttachment::factory()->for($lesson)->create([
            'name' => $fileName,
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => strlen($content),
        ]);
    }

    /**
     * Generate a minimal valid PDF payload so attachment downloads work without 404.
     */
    private function minimalPdf(string $title, string $summary): string
    {
        $safeTitle = str_replace(['(', ')', '\\'], '', $title);
        $safeSummary = str_replace(['(', ')', '\\'], '', Str::limit($summary, 90));
        $stream = "BT /F1 14 Tf 50 750 Td ({$safeTitle}) Tj 0 -24 Td /F1 10 Tf ({$safeSummary}) Tj ET";

        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            .'4 0 obj << /Length '.strlen($stream)." >> stream\n{$stream}\nendstream endobj\n"
            ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000390 00000 n \n"
            ."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n460\n%%EOF\n";
    }

    /**
     * @param  list<array{type?: QuestionType, body: string, options: list<string>, correct: list<int>, explanation?: string}>  $questions
     */
    private function createQuiz(Lesson $lesson, array $questions, ?int $timeLimitMinutes = null, ?int $maxAttempts = null): void
    {
        $quiz = Quiz::factory()->for($lesson)->create([
            'instructions' => 'Jawab seluruh pertanyaan dengan teliti. Nilai minimal kelulusan adalah 70%.',
            'time_limit_minutes' => $timeLimitMinutes,
            'passing_score' => 70,
            'max_attempts' => $maxAttempts,
        ]);

        foreach ($questions as $position => $question) {
            $type = $question['type'] ?? match (true) {
                $question['options'] === ['Benar', 'Salah'] => QuestionType::TrueFalse,
                count($question['correct']) > 1 => QuestionType::MultipleChoice,
                default => QuestionType::SingleChoice,
            };

            Question::factory()
                ->for($quiz)
                ->withOptions($question['options'], $question['correct'])
                ->create([
                    'type' => $type,
                    'body' => $question['body'],
                    'explanation' => $question['explanation'] ?? null,
                    'points' => 1,
                    'position' => $position + 1,
                ]);
        }
    }

    private function lessonContent(string $title, LessonType $type): string
    {
        if ($type === LessonType::File) {
            return '<p>Silakan unduh dokumen materi <strong>'.e($title).'</strong> pada bagian lampiran di bawah ini sebagai panduan belajar dan referensi praktik.</p>';
        }

        return '<p>Selamat datang di materi <strong>'.e($title).'</strong>. Pada sesi ini kita membahas konsep inti secara bertahap dan langsung menghubungkannya dengan studi kasus di proyek nyata.</p>'
            .'<h3>Poin Pembelajaran</h3>'
            .'<ul><li>Konsep fundamental di balik '.e(Str::lower($title)).'</li><li>Kesalahan umum yang sering terjadi dan cara menghindarinya</li><li>Contoh implementasi yang dapat langsung diterapkan</li></ul>'
            .'<p>Catat hal penting selama belajar, lalu diskusikan kendala Anda pada kolom komentar di bawah materi ini.</p>';
    }

    /**
     * @return array<string, mixed>
     */
    private function text(string $title, int $duration = 10): array
    {
        return ['type' => LessonType::Text, 'title' => $title, 'duration' => $duration];
    }

    /**
     * @return array<string, mixed>
     */
    private function video(string $title, string $youtubeId, int $duration = 15): array
    {
        return ['type' => LessonType::Video, 'title' => $title, 'video' => $youtubeId, 'duration' => $duration];
    }

    /**
     * @return array<string, mixed>
     */
    private function file(string $title, string $fileName, string $summary, int $duration = 10): array
    {
        return ['type' => LessonType::File, 'title' => $title, 'file_name' => $fileName, 'file_summary' => $summary, 'duration' => $duration];
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @return array<string, mixed>
     */
    private function quiz(string $title, array $questions, ?int $timeLimit = null, ?int $maxAttempts = null): array
    {
        return [
            'type' => LessonType::Quiz,
            'title' => $title,
            'duration' => $timeLimit ?? 10,
            'time_limit' => $timeLimit,
            'max_attempts' => $maxAttempts,
            'questions' => $questions,
        ];
    }

    /**
     * @param  list<string>  $options
     * @param  list<int>  $correct
     * @return array<string, mixed>
     */
    private function q(string $body, array $options, array $correct, ?string $explanation = null, ?QuestionType $type = null): array
    {
        return [
            'type' => $type,
            'body' => $body,
            'options' => $options,
            'correct' => $correct,
            'explanation' => $explanation,
        ];
    }

    /**
     * @param  list<string>  $acceptedAnswers
     * @return array<string, mixed>
     */
    private function shortQ(string $body, array $acceptedAnswers, ?string $explanation = null): array
    {
        return [
            'type' => QuestionType::ShortAnswer,
            'body' => $body,
            'options' => $acceptedAnswers,
            'correct' => array_keys($acceptedAnswers),
            'explanation' => $explanation,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function assignment(string $title, string $instructions, int $dueInDays): array
    {
        return [
            'type' => LessonType::Assignment,
            'title' => $title,
            'duration' => 60,
            'instructions' => '<p>'.$instructions.'</p><p>Kirimkan ringkasan pengerjaan dan lampirkan berkas proyek (PDF/ZIP) apabila diperlukan.</p>',
            'due_in_days' => $dueInDays,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalog(): array
    {
        return [
            [
                'title' => 'Laravel Modern: Membangun Aplikasi Web Siap Produksi',
                'category' => 'pengembangan-web',
                'instructor' => 'instructor@lms.test',
                'level' => CourseLevel::Intermediate,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Pelajari arsitektur Laravel dari routing, Eloquent, queue, hingga automated testing dengan membangun aplikasi SaaS nyata.',
                'description' => '<p>Kursus intensif ini membimbing Anda membangun aplikasi web skala produksi dengan Laravel. Mulai dari perancangan database, validasi, otorisasi, hingga deployment.</p><ul><li>Relasi Eloquent & optimasi query N+1</li><li>Form Request, Policy, dan autentikasi</li><li>Queue, Event, dan Notifikasi</li><li>Pengujian fitur otomatis dengan Pest</li></ul>',
                'sections' => [
                    ['title' => 'Persiapan & Fondasi', 'description' => 'Menyiapkan lingkungan kerja dan memahami alur request Laravel.', 'lessons' => [
                        $this->video('Pengenalan & Gambaran Umum Kursus', 'ImtZ5yENzgE', 8),
                        $this->file('Modul Panduan Instalasi PHP & Laravel', 'panduan-instalasi-laravel.pdf', 'Langkah instalasi PHP 8.4, Composer, Herd, dan struktur direktori Laravel.', 10),
                        $this->video('Routing, Controller, dan Blade/Inertia', 'MFh0Fd7BsjE', 18),
                        $this->quiz('Kuis: Fundamental Laravel', [
                            $this->q('File manakah yang mendefinisikan rute web utama pada aplikasi Laravel?', ['routes/web.php', 'app/Http/Kernel.php', 'config/app.php', 'public/index.php'], [0], 'Semua rute berbasis sesi web didaftarkan di routes/web.php.'),
                            $this->q('Artisan adalah antarmuka baris perintah (CLI) bawaan Laravel.', ['Benar', 'Salah'], [0]),
                            $this->shortQ('Tuliskan perintah Artisan untuk membuat controller baru (tanpa nama class):', ['php artisan make:controller', 'make:controller'], 'Gunakan php artisan make:controller NamaController.'),
                        ], timeLimit: 15, maxAttempts: 3),
                    ]],
                    ['title' => 'Pengolahan Data & Eloquent', 'description' => 'Merancang skema database yang bersih dan efisien.', 'lessons' => [
                        $this->video('Migration dan Perancangan Skema', 'ImtZ5yENzgE', 20),
                        $this->text('Relasi Eloquent dalam Praktik Nyata', 15),
                        $this->text('Menghindari Masalah N+1 Query', 12),
                        $this->assignment('Tugas: Rancang Skema Database Blog Multi-Penulis', 'Rancang struktur tabel untuk blog multi-penulis dengan artikel, kategori, tag, dan komentar. Sertakan file migration dan penjelasan relasinya.', -12),
                    ]],
                    ['title' => 'Keamanan & Proses Latar Belakang', 'description' => 'Validasi, otorisasi, dan queue job.', 'lessons' => [
                        $this->video('Form Request dan Validasi Input', 'MFh0Fd7BsjE', 16),
                        $this->text('Policy dan Gate untuk Otorisasi', 14),
                        $this->video('Queue, Job, dan Notifikasi Email', 'ImtZ5yENzgE', 22),
                        $this->quiz('Kuis: Validasi & Otorisasi', [
                            $this->q('Di mana aturan validasi yang kompleks sebaiknya diletakkan?', ['Di dalam class Form Request', 'Di file tampilan Blade/TSX', 'Di dalam file migration', 'Di dalam .env'], [0]),
                            $this->q('Manakah cara yang valid untuk memeriksa otorisasi di Laravel? (Pilih semua yang benar)', ['Gate::authorize()', '$this->authorize() di controller', 'Middleware can', 'php artisan authorize'], [0, 1, 2]),
                            $this->q('Job pada queue berjalan secara sinkron bila QUEUE_CONNECTION bernilai sync.', ['Benar', 'Salah'], [0]),
                        ]),
                    ]],
                    ['title' => 'Pengujian & Deployment', 'description' => 'Rilis aplikasi dengan percaya diri.', 'lessons' => [
                        $this->text('Menulis Feature Test dengan Pest', 18),
                        $this->video('Checklist Deployment ke Produksi', 'MFh0Fd7BsjE', 20),
                        $this->assignment('Proyek Akhir: REST API Manajemen Tugas', 'Bangun API manajemen tugas sederhana lengkap dengan autentikasi, CRUD tugas, dan minimal 5 feature test yang lulus.', 9),
                    ]],
                ],
            ],
            [
                'title' => 'JavaScript Fundamental untuk Pemula',
                'category' => 'pengembangan-web',
                'instructor' => 'instructor@lms.test',
                'level' => CourseLevel::Beginner,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Public,
                'is_sequential' => true,
                'summary' => 'Kuasai variabel, fungsi, array, objek, dan manipulasi DOM dari nol melalui proyek interaktif.',
                'description' => '<p>Belum pernah menulis kode sebelumnya? Mulai dari sini. Kursus ini mengajarkan JavaScript secara terstruktur dan berurutan agar pemahaman Anda kuat di setiap tahap.</p>',
                'sections' => [
                    ['title' => 'Langkah Awal JavaScript', 'description' => 'Mengenal sintaks dasar dan tipe data.', 'lessons' => [
                        $this->video('Apa Itu JavaScript?', 'PkZNo7MFNFg', 10),
                        $this->text('Variabel, Tipe Data, dan Operator', 12),
                        $this->quiz('Kuis: Dasar JavaScript', [
                            $this->q('Keyword manakah yang mendeklarasikan variabel yang nilainya tidak dapat di-reassign?', ['const', 'let', 'var', 'static'], [0]),
                            $this->q('typeof null menghasilkan "object" di JavaScript.', ['Benar', 'Salah'], [0]),
                            $this->q('Manakah yang termasuk tipe data primitif? (Pilih semua yang benar)', ['string', 'number', 'boolean', 'array'], [0, 1, 2]),
                        ]),
                    ]],
                    ['title' => 'Fungsi & Koleksi Data', 'description' => 'Menulis kode modular dengan array dan objek.', 'lessons' => [
                        $this->video('Function dan Arrow Function', 'PkZNo7MFNFg', 16),
                        $this->text('Manipulasi Array (map, filter, reduce)', 14),
                        $this->assignment('Tugas: Kalkulator Keranjang Belanja', 'Buat kumpulan fungsi untuk menambah item ke keranjang, menerapkan kode diskon, dan menghitung total akhir beserta pajak.', -4),
                    ]],
                    ['title' => 'Interaksi DOM', 'description' => 'Membuat halaman web merespons aksi pengguna.', 'lessons' => [
                        $this->video('Memilih dan Mengubah Elemen DOM', 'PkZNo7MFNFg', 15),
                        $this->text('Event Listener dan Form Handling', 12),
                        $this->assignment('Tugas: Aplikasi To-Do List Sederhana', 'Bangun halaman interaktif untuk menambah, mencentang, dan menghapus daftar tugas menggunakan vanilla JavaScript.', 6),
                    ]],
                ],
            ],
            [
                'title' => 'Analisis Data Bisnis dengan Python & Pandas',
                'category' => 'data-dan-ai',
                'instructor' => 'nadia.kusuma@lms.test',
                'level' => CourseLevel::Intermediate,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Bersihkan data mentah, lakukan eksplorasi dengan Pandas, dan sajikan insight bisnis melalui visualisasi yang jelas.',
                'description' => '<p>Pelajari alur kerja harian seorang data analyst di perusahaan: memuat dataset kotor, melakukan pembersihan data, agregasi bisnis, hingga menyusun laporan visual.</p>',
                'sections' => [
                    ['title' => 'Python untuk Analis Data', 'description' => 'Persiapan Jupyter Notebook dan struktur data Python.', 'lessons' => [
                        $this->video('Setup Jupyter Notebook & Pandas', 'rfscVS0vtbw', 12),
                        $this->file('Dataset Latihan Penjualan Ritel (Panduan)', 'panduan-dataset-ritel.pdf', 'Deskripsi kolom dataset transaksi ritel untuk latihan eksplorasi data.', 8),
                        $this->text('List, Dictionary, dan List Comprehension', 14),
                    ]],
                    ['title' => 'Eksplorasi Data dengan Pandas', 'description' => 'Inti pengolahan DataFrame.', 'lessons' => [
                        $this->video('Series dan DataFrame', 'rfscVS0vtbw', 18),
                        $this->text('Menangani Data Kosong & Duplikat', 16),
                        $this->quiz('Kuis: Esensi Pandas', [
                            $this->q('Method manakah yang menampilkan 5 baris pertama pada DataFrame?', ['head()', 'top()', 'first()', 'show()'], [0]),
                            $this->shortQ('Tuliskan nama method Pandas untuk menghapus baris yang memiliki nilai NaN/kosong:', ['dropna', 'dropna()'], 'df.dropna() menghapus baris dengan nilai kosong.'),
                            $this->q('groupby() dapat dikombinasikan dengan agg() untuk menghitung beberapa metrik sekaligus.', ['Benar', 'Salah'], [0]),
                        ]),
                    ]],
                    ['title' => 'Visualisasi & Pelaporan', 'description' => 'Menyampaikan temuan data ke pemangku kepentingan.', 'lessons' => [
                        $this->video('Membuat Grafik dengan Matplotlib', 'rfscVS0vtbw', 20),
                        $this->text('Memilih Jenis Grafik yang Tepat', 10),
                        $this->assignment('Proyek: Laporan Performa Penjualan Kuartalan', 'Analisis dataset penjualan yang tersedia untuk menjawab wilayah dengan pertumbuhan tercepat, produk terlaris, dan tren musiman.', 12),
                    ]],
                ],
            ],
            [
                'title' => 'Dasar-Dasar Machine Learning Terapan',
                'category' => 'data-dan-ai',
                'instructor' => 'nadia.kusuma@lms.test',
                'level' => CourseLevel::Advanced,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Pahami cara kerja model machine learning, latih algoritma dengan scikit-learn, dan evaluasi performanya secara tepat.',
                'description' => '<p>Melampaui teori dasar: pelajari intuisi matematis dan praktik pelatihan model regresi, klasifikasi, serta clustering pada kasus bisnis nyata.</p>',
                'sections' => [
                    ['title' => 'Konsep Inti Machine Learning', 'description' => 'Memahami supervised dan unsupervised learning.', 'lessons' => [
                        $this->video('Apa Itu Machine Learning?', 'ua-CiDNNj30', 14),
                        $this->text('Fitur, Label, dan Bias-Variance Trade-off', 15),
                        $this->quiz('Kuis: Konsep ML', [
                            $this->q('Memprediksi harga rumah berdasarkan luas tanah termasuk tugas?', ['Regresi', 'Clustering', 'Klasifikasi', 'Reduksi dimensi'], [0]),
                            $this->q('Model yang akurat di data latih namun buruk di data baru mengalami overfitting.', ['Benar', 'Salah'], [0]),
                            $this->q('Manakah yang termasuk algoritma supervised learning? (Pilih semua yang benar)', ['Linear Regression', 'Decision Tree', 'Logistic Regression', 'K-Means'], [0, 1, 2]),
                        ]),
                    ]],
                    ['title' => 'Algoritma Utama & Evaluasi', 'description' => 'Melatih dan mengukur kualitas model.', 'lessons' => [
                        $this->video('Linear & Logistic Regression', 'ua-CiDNNj30', 22),
                        $this->text('Precision, Recall, dan Confusion Matrix', 16),
                        $this->assignment('Tugas: Prediksi Customer Churn', 'Latih minimal dua model klasifikasi pada dataset churn, bandingkan skor F1 dengan cross-validation, dan pilih model terbaik.', -7),
                    ]],
                ],
            ],
            [
                'title' => 'Desain UI/UX Modern dengan Figma',
                'category' => 'desain-ui-ux',
                'instructor' => 'dimas.wijaya@lms.test',
                'level' => CourseLevel::Beginner,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Rancang antarmuka aplikasi yang bersih dan mudah digunakan di Figma, dari wireframe hingga prototipe interaktif.',
                'description' => '<p>Pelajari prinsip desain antarmuka, riset pengguna, tipografi, sistem warna, serta komponen Auto Layout di Figma untuk portofolio Anda.</p>',
                'sections' => [
                    ['title' => 'Design Thinking & Riset', 'description' => 'Memulai desain dari kebutuhan pengguna.', 'lessons' => [
                        $this->video('Prinsip Pengalaman Pengguna yang Baik', 'c9Wg6Cb_YlU', 12),
                        $this->text('Menyusun User Persona dan User Flow', 14),
                    ]],
                    ['title' => 'Sistem Visual & Tipografi', 'description' => 'Membangun hierarki visual yang konsisten.', 'lessons' => [
                        $this->text('Dasar Tipografi dan Warna Antarmuka', 12),
                        $this->video('Grid dan Sistem Spasi 8pt', 'c9Wg6Cb_YlU', 15),
                        $this->quiz('Kuis: Prinsip Desain Visual', [
                            $this->q('Berapa rasio kontras minimum yang direkomendasikan untuk teks isi (WCAG AA)?', ['4.5:1', '2:1', '3:1', '7:1'], [0]),
                            $this->q('Penggunaan skala spasi yang konsisten mempermudah pemeliharaan tata letak.', ['Benar', 'Salah'], [0]),
                            $this->q('Elemen apa yang membangun hierarki visual? (Pilih semua yang benar)', ['Ukuran', 'Warna', 'Spasi', 'Nama file'], [0, 1, 2]),
                        ]),
                    ]],
                    ['title' => 'Prototyping di Figma', 'description' => 'Mengubah desain statis menjadi prototipe interaktif.', 'lessons' => [
                        $this->video('Component, Variant, dan Auto Layout', 'c9Wg6Cb_YlU', 18),
                        $this->assignment('Proyek: Redesain Alur Onboarding Aplikasi Mobile', 'Pilih satu aplikasi yang sering Anda gunakan, analisis kendala onboarding-nya, lalu buat ulang prototipe alurnya di Figma.', 7),
                    ]],
                ],
            ],
            [
                'title' => 'Pengembangan Aplikasi Cross-Platform dengan Flutter',
                'category' => 'pengembangan-mobile',
                'instructor' => 'rizky.pratama@lms.test',
                'level' => CourseLevel::Intermediate,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Private,
                'enroll_code' => 'FLUTTER7',
                'max_students' => 25,
                'starts_in_days' => -20,
                'ends_in_days' => 40,
                'summary' => 'Kelas privat berbasis cohort untuk membangun aplikasi Android dan iOS menggunakan Dart & Flutter.',
                'description' => '<p>Kursus privat ini hanya dapat diakses menggunakan kode pendaftaran kelas. Anda akan membangun aplikasi pelacak kebiasaan lengkap dengan penyimpanan lokal dan REST API.</p>',
                'sections' => [
                    ['title' => 'Dasar Dart & Flutter', 'description' => 'Mengenal ekosistem Flutter dan widget dasar.', 'lessons' => [
                        $this->video('Instalasi Flutter & Proyek Pertama', 'VPvVD8t02U8', 15),
                        $this->text('Bahasa Dart dalam 20 Menit', 20),
                        $this->text('Stateless vs Stateful Widget', 12),
                    ]],
                    ['title' => 'Layout, Navigasi, & State', 'description' => 'Menyusun halaman dan mengelola state aplikasi.', 'lessons' => [
                        $this->video('Row, Column, dan Stack Layout', 'VPvVD8t02U8', 16),
                        $this->quiz('Kuis: Widget Flutter', [
                            $this->q('Widget manakah yang menyusun children secara vertikal?', ['Column', 'Row', 'Stack', 'Wrap'], [0]),
                            $this->q('setState() memberi tahu Flutter untuk membangun ulang StatefulWidget.', ['Benar', 'Salah'], [0]),
                            $this->shortQ('Bahasa pemrograman apa yang digunakan untuk menulis aplikasi Flutter?', ['Dart'], 'Flutter menggunakan bahasa Dart dari Google.'),
                        ]),
                        $this->assignment('Tugas: MVP Aplikasi Habit Tracker', 'Bangun aplikasi pelacak kebiasaan harian dengan fitur tambah kebiasaan, checklist harian, dan ringkasan mingguan.', 14),
                    ]],
                ],
            ],
            [
                'title' => 'Strategi Pemasaran Digital: Dari Nol ke Pertumbuhan',
                'category' => 'pemasaran-digital',
                'instructor' => 'dimas.wijaya@lms.test',
                'level' => CourseLevel::Beginner,
                'status' => CourseStatus::Published,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Rancang kampanye pemasaran lintas kanal SEO, media sosial, dan email marketing yang terukur.',
                'description' => '<p>Pengantar praktis pemasaran digital modern untuk pemilik bisnis maupun marketer pemula. Anda akan menyusun rencana pemasaran 90 hari lengkap dengan KPI.</p>',
                'sections' => [
                    ['title' => 'Fondasi Strategi & Riset Pasar', 'description' => 'Memahami funnel dan target audiens.', 'lessons' => [
                        $this->video('Marketing Funnel Modern', 'nU-IIXBWlS4', 12),
                        $this->text('Menentukan Ideal Customer Profile (ICP)', 10),
                    ]],
                    ['title' => 'Kanal Pertumbuhan & Analitik', 'description' => 'Mengoptimalkan SEO, konten, dan metrik.', 'lessons' => [
                        $this->text('Dasar SEO On-Page & Konten', 14),
                        $this->quiz('Kuis: Kanal Pemasaran', [
                            $this->q('Apa kepanjangan dari SEO?', ['Search Engine Optimization', 'Social Engagement Output', 'Search Engagement Order', 'Site Experience Optimization'], [0]),
                            $this->q('Email marketing umumnya memiliki ROI yang tinggi dibanding banyak kanal lain.', ['Benar', 'Salah'], [0]),
                            $this->q('Metrik manakah yang mengukur interaksi di media sosial? (Pilih semua yang benar)', ['Likes', 'Shares', 'Comments', 'Server uptime'], [0, 1, 2]),
                        ]),
                        $this->assignment('Proyek: Rencana Pemasaran 90 Hari', 'Susun rencana pemasaran 90 hari untuk UMKM pilihan Anda: target audiens, kanal utama, kalender konten, dan KPI keberhasilan.', -2),
                    ]],
                ],
            ],
            [
                'title' => 'Manajemen Produk Digital: Discovery hingga Launch',
                'category' => 'bisnis-dan-produk',
                'instructor' => 'nadia.kusuma@lms.test',
                'level' => CourseLevel::Beginner,
                'status' => CourseStatus::Draft,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Pelajari bagaimana Product Manager memvalidasi masalah pengguna, memprioritaskan roadmap, dan merilis fitur.',
                'description' => '<p>Kursus ini sedang dalam tahap penyusunan akhir. Membahas framework discovery, RICE scoring, dan kolaborasi lintas tim.</p>',
                'sections' => [
                    ['title' => 'Peran Product Manager', 'description' => 'Memahami tanggung jawab PM dan customer discovery.', 'lessons' => [
                        $this->video('Sehari Menjadi Product Manager', 'yUOC-Y0f5ZQ', 10),
                        $this->text('Product Thinking vs Project Thinking', 12),
                    ]],
                    ['title' => 'Prioritas & Eksekusi', 'description' => 'Menyusun roadmap berbasis dampak.', 'lessons' => [
                        $this->text('Framework Prioritas RICE', 12),
                        $this->assignment('Tugas: Menulis Product Brief', 'Tulis dokumen Product Brief 1 halaman untuk fitur baru: masalah, target pengguna, metrik sukses, dan batasan ruang lingkup.', 20),
                    ]],
                ],
            ],
            [
                'title' => 'Arsitektur Backend & API Skalabel (Edisi Batch Awal)',
                'category' => 'pengembangan-web',
                'instructor' => 'rizky.pratama@lms.test',
                'level' => CourseLevel::Advanced,
                'status' => CourseStatus::Archived,
                'visibility' => CourseVisibility::Public,
                'summary' => 'Materi arsip pelatihan batch sebelumnya mengenai desain REST API, caching Redis, dan rate limiting.',
                'description' => '<p>Kursus ini telah diarsipkan setelah Batch 1 selesai sebagai referensi kurikulum terdahulu.</p>',
                'sections' => [
                    ['title' => 'Desain API & Performa', 'description' => 'Standar kontrak API dan strategi caching.', 'lessons' => [
                        $this->text('Konvensi REST API & Versioning', 15),
                        $this->text('Strategi Caching dengan Redis', 15),
                    ]],
                ],
            ],
        ];
    }
}
