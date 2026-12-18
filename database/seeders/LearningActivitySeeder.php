<?php

namespace Database\Seeders;

use App\Actions\Lms\RecalculateCourseProgress;
use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use App\Enums\EnrollmentStatus;
use App\Enums\LessonType;
use App\Enums\QuestionType;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Comment;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class LearningActivitySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Progress of the demo student account per course title.
     *
     * @var array<string, array{progress: float, enrolled_days_ago: int}>
     */
    private const array DEMO_STUDENT_COURSES = [
        'Laravel Modern: Membangun Aplikasi Web Siap Produksi' => ['progress' => 0.45, 'enrolled_days_ago' => 60],
        'JavaScript Fundamental untuk Pemula' => ['progress' => 0.55, 'enrolled_days_ago' => 40],
        'Analisis Data Bisnis dengan Python & Pandas' => ['progress' => 0.3, 'enrolled_days_ago' => 18],
        'Desain UI/UX Modern dengan Figma' => ['progress' => 1.0, 'enrolled_days_ago' => 75],
    ];

    public function __construct(private RecalculateCourseProgress $recalculateCourseProgress) {}

    /**
     * Seed enrollments, lesson completions, quiz attempts, submissions, reviews, announcements, and comments.
     */
    public function run(): void
    {
        fake()->seed(20261218);

        $demoStudent = User::query()->where('email', 'student@lms.test')->first();

        $students = User::query()
            ->where('role', UserRole::Student)
            ->where('is_active', true)
            ->when($demoStudent, fn ($query) => $query->whereKeyNot($demoStudent->id))
            ->orderBy('id')
            ->get();

        $courses = Course::query()
            ->whereIn('status', [CourseStatus::Published, CourseStatus::Archived])
            ->with([
                'sections' => fn ($query) => $query->orderBy('position'),
                'sections.lessons' => fn ($query) => $query->orderBy('position'),
                'sections.lessons.quiz.questions.options',
                'sections.lessons.assignment',
            ])
            ->orderBy('id')
            ->get();

        foreach ($courses as $course) {
            $lessons = $course->sections->flatMap->lessons->values();

            $pool = $course->status === CourseStatus::Archived
                ? $students->where('batch', 1)->values()
                : $students;

            $enrollmentCount = match (true) {
                $course->status === CourseStatus::Archived => min(6, $pool->count()),
                $course->visibility === CourseVisibility::Private => fake()->numberBetween(7, 10),
                default => fake()->numberBetween(14, 24),
            };

            /** @var list<User> $enrollees */
            $enrollees = fake()->randomElements($pool->all(), min($enrollmentCount, $pool->count()));

            foreach ($enrollees as $student) {
                $isDropped = $course->status !== CourseStatus::Archived && fake()->boolean(8);
                $progress = $isDropped
                    ? fake()->randomFloat(2, 0, 0.25)
                    : $this->progressForBatch($student->batch);

                $enrolledDaysAgo = match ($student->batch) {
                    1 => fake()->numberBetween(60, 100),
                    2 => fake()->numberBetween(20, 50),
                    default => fake()->numberBetween(2, 16),
                };

                $this->enroll(
                    course: $course,
                    lessons: $lessons,
                    student: $student,
                    progress: $progress,
                    enrolledDaysAgo: $enrolledDaysAgo,
                    isDropped: $isDropped,
                );
            }

            if ($demoStudent && isset(self::DEMO_STUDENT_COURSES[$course->title])) {
                $settings = self::DEMO_STUDENT_COURSES[$course->title];

                $this->enroll($course, $lessons, $demoStudent, $settings['progress'], $settings['enrolled_days_ago'], isRecentlyActive: true);
            }

            if ($course->status === CourseStatus::Published) {
                $this->seedAnnouncements($course);
                $this->seedComments($course, $lessons);
            }
        }
    }

    /**
     * Enroll the student and replay their learning history up to the given share of lessons.
     *
     * @param  Collection<int, Lesson>  $lessons
     */
    private function enroll(
        Course $course,
        Collection $lessons,
        User $student,
        float $progress,
        int $enrolledDaysAgo,
        bool $isDropped = false,
        bool $isRecentlyActive = false,
    ): void {
        $enrolledAt = CarbonImmutable::now()->subDays($enrolledDaysAgo)->subMinutes(fake()->numberBetween(30, 600));

        $enrollment = Enrollment::factory()->for($student)->for($course)->create([
            'status' => $isDropped ? EnrollmentStatus::Dropped : EnrollmentStatus::Active,
            'progress_percent' => 0,
            'enrolled_at' => $enrolledAt,
            'created_at' => $enrolledAt,
            'updated_at' => $enrolledAt,
        ]);

        $completedLessons = $lessons->take((int) round($progress * $lessons->count()));
        $completionTimes = $this->completionTimes($enrolledAt, $completedLessons->count(), $isRecentlyActive);

        foreach ($completedLessons->values() as $index => $lesson) {
            $completedAt = $completionTimes[$index];

            LessonCompletion::factory()->for($student)->for($lesson)->create(['completed_at' => $completedAt]);

            if ($lesson->type === LessonType::Quiz && $lesson->quiz) {
                $attemptNumber = 1;

                if (fake()->boolean(30)) {
                    $this->createQuizAttempt($lesson->quiz, $student, $attemptNumber++, $completedAt->subHours(fake()->numberBetween(1, 20)), passed: false);
                }

                $this->createQuizAttempt($lesson->quiz, $student, $attemptNumber, $completedAt, passed: true);
            }

            if ($lesson->type === LessonType::Assignment && $lesson->assignment) {
                $this->createSubmission($lesson->assignment, $student, $completedAt, $course->instructor_id);
            }
        }

        $nextLesson = $lessons->get($completedLessons->count());

        if (! $isDropped && $nextLesson?->type === LessonType::Quiz && $nextLesson->quiz && fake()->boolean(40)) {
            $this->createQuizAttempt($nextLesson->quiz, $student, 1, CarbonImmutable::now()->subHours(fake()->numberBetween(2, 72)), passed: false);
        }

        $enrollment = $this->recalculateCourseProgress->handle($enrollment);

        $lastCompletion = $completionTimes === [] ? null : end($completionTimes);

        $enrollment->forceFill([
            'last_lesson_id' => $completedLessons->last()?->id,
            'completed_at' => $enrollment->status === EnrollmentStatus::Completed ? $lastCompletion : null,
            'updated_at' => $lastCompletion ?? $enrolledAt,
        ])->save();

        if (! $isDropped && $progress >= 0.5 && fake()->boolean(60)) {
            $this->createReview($course, $student, $lastCompletion ?? $enrolledAt);
        }
    }

    /**
     * Batch 1 tends to be completed or nearly done; Batch 2 is mid-way; Batch 3 is just starting.
     */
    private function progressForBatch(?int $batch): float
    {
        return match ($batch) {
            1 => fake()->boolean(65) ? 1.0 : fake()->randomFloat(2, 0.75, 0.95),
            2 => fake()->boolean(15) ? 1.0 : fake()->randomFloat(2, 0.25, 0.85),
            default => fake()->boolean(20) ? 0.0 : fake()->randomFloat(2, 0.1, 0.35),
        };
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function completionTimes(CarbonImmutable $enrolledAt, int $count, bool $isRecentlyActive): array
    {
        $windowStart = $enrolledAt->max(CarbonImmutable::now()->subDays(30))->addMinutes(10);
        $windowEnd = CarbonImmutable::now()->subMinutes($isRecentlyActive ? 15 : fake()->numberBetween(15, 60 * 24 * 14));

        if ($windowStart->greaterThanOrEqualTo($windowEnd)) {
            $windowEnd = CarbonImmutable::now()->subMinutes(15);
        }

        $times = [];

        for ($i = 0; $i < $count; $i++) {
            $times[] = CarbonImmutable::instance(fake()->dateTimeBetween($windowStart->toDateTime(), $windowEnd->toDateTime()));
        }

        usort($times, fn (CarbonImmutable $a, CarbonImmutable $b): int => $a <=> $b);

        return $times;
    }

    private function createQuizAttempt(Quiz $quiz, User $student, int $attemptNumber, CarbonImmutable $submittedAt, bool $passed): void
    {
        /** @var Collection<int, Question> $questions */
        $questions = $quiz->questions->sortBy('position')->values();
        $wrongCount = $passed ? 0 : fake()->numberBetween(1, max(1, $questions->count() - 1));
        $wrongQuestionIds = fake()->randomElements($questions->pluck('id')->all(), $wrongCount);

        $maxScore = (float) $questions->sum('points');
        $score = (float) $questions->whereNotIn('id', $wrongQuestionIds)->sum('points');
        $percentage = $maxScore > 0 ? round($score / $maxScore * 100, 2) : 0.0;
        $startedAt = $submittedAt->subMinutes(fake()->numberBetween(3, 15));

        $attempt = QuizAttempt::factory()
            ->for($quiz)
            ->for($student)
            ->submitted($percentage, $percentage >= $quiz->passing_score)
            ->create([
                'attempt_number' => $attemptNumber,
                'question_ids' => $questions->pluck('id')->all(),
                'started_at' => $startedAt,
                'submitted_at' => $submittedAt,
                'score' => $score,
                'max_score' => $maxScore,
                'created_at' => $startedAt,
                'updated_at' => $submittedAt,
            ]);

        foreach ($questions as $question) {
            $isCorrect = ! in_array($question->id, $wrongQuestionIds, true);
            $isShortAnswer = $question->type === QuestionType::ShortAnswer;

            $selectedOptionIds = null;
            $textAnswer = null;

            if ($isShortAnswer) {
                $textAnswer = $isCorrect
                    ? (string) ($question->options->where('is_correct', true)->first()?->body ?? '')
                    : 'jawaban kurang tepat';
            } else {
                $selectedOptionIds = $isCorrect
                    ? $question->options->where('is_correct', true)->pluck('id')->values()->all()
                    : $question->options->where('is_correct', false)->take(1)->pluck('id')->values()->all();
            }

            QuizAnswer::factory()->for($attempt, 'attempt')->for($question)->create([
                'selected_option_ids' => $selectedOptionIds,
                'text_answer' => $textAnswer,
                'is_correct' => $isCorrect,
                'points_awarded' => $isCorrect ? $question->points : 0,
            ]);
        }
    }

    private function createSubmission(Assignment $assignment, User $student, CarbonImmutable $submittedAt, int $instructorId): void
    {
        $isGraded = $submittedAt->lessThan(CarbonImmutable::now()->subDays(2)) && fake()->boolean(80);
        $gradedAt = $isGraded ? $submittedAt->addHours(fake()->numberBetween(12, 72))->min(CarbonImmutable::now()) : null;

        AssignmentSubmission::factory()->for($assignment)->for($student)->create([
            'text_content' => fake()->randomElement([
                'Berikut hasil pengerjaan tugas saya. Saya fokus menjaga struktur kode tetap rapi dan menuliskan catatan keputusan desain di README.',
                'Tugas telah saya selesaikan sesuai instruksi. Bagian yang paling menantang adalah menangani edge case pada validasi input.',
                'Mohon tinjau hasil pekerjaan saya. Saya juga menyertakan ringkasan pengujian dan tangkapan layar hasil akhirnya.',
                'Saya mencoba dua pendekatan berbeda lalu memilih solusi yang paling efisien dan mudah dipelihara.',
                'Pengumpulan tugas tepat waktu. Sangat terbuka terhadap masukan untuk perbaikan pada iterasi berikutnya.',
            ]),
            'status' => $isGraded ? SubmissionStatus::Graded : SubmissionStatus::Submitted,
            'is_late' => $assignment->due_at !== null && $submittedAt->greaterThan($assignment->due_at),
            'submitted_at' => $submittedAt,
            'score' => $isGraded ? fake()->numberBetween(68, 98) : null,
            'feedback' => $isGraded ? fake()->randomElement([
                'Kerja bagus! Struktur pengerjaan jelas dan mudah diikuti.',
                'Hasil sudah solid. Perhatikan lagi penanganan kasus batas (edge case) ke depannya.',
                'Penjelasan cukup baik, akan lebih kuat jika disertai contoh pengujian tambahan.',
                'Sangat memuaskan, salah satu pengumpulan terbaik di batch ini.',
                'Awal yang baik. Silakan tinjau kembali catatan pada materi sebelumnya untuk penyempurnaan.',
            ]) : null,
            'graded_by' => $isGraded ? $instructorId : null,
            'graded_at' => $gradedAt,
            'created_at' => $submittedAt,
            'updated_at' => $gradedAt ?? $submittedAt,
        ]);
    }

    private function createReview(Course $course, User $student, CarbonImmutable $after): void
    {
        $rating = fake()->randomElement([3, 4, 4, 4, 5, 5, 5, 5]);
        $reviewedAt = $after->addHours(fake()->numberBetween(1, 48))->min(CarbonImmutable::now());

        CourseReview::factory()->for($course)->for($student)->create([
            'rating' => $rating,
            'body' => fake()->randomElement(match ($rating) {
                5 => [
                    'Materi sangat terstruktur dan mudah dipahami! Studi kasusnya langsung relevan dengan pekerjaan sehari-hari.',
                    'Penjelasan instruktur jelas, alurnya enak diikuti, dan tugasnya benar-benar melatih pemahaman.',
                    'Salah satu kelas online terbaik yang pernah saya ikuti. Langsung bisa dipraktikkan di proyek kantor.',
                ],
                4 => [
                    'Konten bagus dan lengkap. Kuis di setiap bab sangat membantu mengukur pemahaman.',
                    'Materi cukup padat dan aplikatif. Akan lebih mantap jika ada tambahan contoh studi kasus lanjutan.',
                    'Pengalaman belajar menyenangkan, umpan balik tugas dari instruktur juga cepat.',
                ],
                default => [
                    'Pengantar yang baik, meskipun beberapa bagian terasa cukup cepat temponya.',
                    'Materinya bermanfaat, namun saya berharap pembahasan di bab akhir lebih mendalam.',
                ],
            }),
            'created_at' => $reviewedAt,
            'updated_at' => $reviewedAt,
        ]);
    }

    private function seedAnnouncements(Course $course): void
    {
        $announcements = [
            [
                'Selamat Datang di Kelas!',
                '<p>Selamat bergabung di kursus ini! Mulailah dari bab pertama secara berurutan. Jika ada kendala teknis atau pertanyaan konsep, silakan tulis di kolom komentar materi terkait.</p>',
                true,
            ],
            [
                'Pembaruan Lampiran & Ringkasan Materi',
                '<p>Saya baru saja menambahkan contoh studi kasus dan dokumen ringkasan baru agar lebih mudah dipelajari ulang sebelum mengerjakan kuis.</p>',
                false,
            ],
            [
                'Pengingat Batas Waktu Pengumpulan Tugas',
                '<p>Jangan lupa memeriksa jadwal tenggat tugas pada bab proyek. Kumpulkan lebih awal agar Anda punya waktu untuk merevisi bila diperlukan.</p>',
                false,
            ],
        ];

        foreach (array_slice($announcements, 0, fake()->numberBetween(1, 3)) as $index => [$title, $body, $isPinned]) {
            $postedAt = CarbonImmutable::now()->subDays(fake()->numberBetween(1, 35) - $index)->subHours(fake()->numberBetween(0, 12));

            Announcement::factory()->for($course)->create([
                'user_id' => $course->instructor_id,
                'title' => $title,
                'body' => $body,
                'is_pinned' => $isPinned,
                'created_at' => $postedAt,
                'updated_at' => $postedAt,
            ]);
        }
    }

    /**
     * @param  Collection<int, Lesson>  $lessons
     */
    private function seedComments(Course $course, Collection $lessons): void
    {
        $commenters = $course->enrollments()->with('user')->get()->pluck('user');

        if ($commenters->isEmpty()) {
            return;
        }

        $questions = [
            'Apakah kode sumber contoh pada materi ini tersedia untuk diunduh sebagai referensi?',
            'Apakah ada rekomendasi bacaan lanjutan untuk memperdalam topik di bab ini?',
            'Saya mendapat hasil sedikit berbeda saat mencoba di komputer lokal, apakah ada versi paket yang perlu disesuaikan?',
            'Penjelasannya sangat runtut, bagian ini akhirnya langsung paham. Terima kasih!',
            'Bagaimana pendekatan terbaik menerapkan pola ini pada proyek tim yang lebih besar?',
        ];

        $replies = [
            'Pertanyaan bagus! Ringkasan dan referensinya sudah saya cantumkan pada lampiran materi.',
            'Terima kasih sudah bertanya. Prinsipnya sama, cukup pecah fungsinya menjadi komponen yang lebih kecil.',
            'Senang bisa membantu! Lanjutkan ke materi berikutnya karena topiknya saling berkaitan.',
        ];

        foreach ($lessons->take(2) as $lesson) {
            foreach (fake()->randomElements($commenters->all(), min(2, $commenters->count())) as $student) {
                $postedAt = CarbonImmutable::now()->subDays(fake()->numberBetween(1, 25))->subHours(fake()->numberBetween(0, 12));

                $comment = Comment::factory()->for($lesson)->for($student)->create([
                    'body' => fake()->randomElement($questions),
                    'created_at' => $postedAt,
                    'updated_at' => $postedAt,
                ]);

                if (fake()->boolean(65)) {
                    $repliedAt = $postedAt->addHours(fake()->numberBetween(2, 30))->min(CarbonImmutable::now());

                    Comment::factory()->replyTo($comment)->create([
                        'user_id' => $course->instructor_id,
                        'body' => fake()->randomElement($replies),
                        'created_at' => $repliedAt,
                        'updated_at' => $repliedAt,
                    ]);
                }
            }
        }
    }
}
