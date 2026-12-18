<?php

namespace App\Actions\Lms;

use App\Enums\LessonType;
use App\Enums\QuizAttemptStatus;
use App\Enums\SubmissionStatus;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\QuizAttempt;

/**
 * @phpstan-type GradebookColumn array{key: string, lesson_id: int, title: string, type: string, max: int|null}
 * @phpstan-type GradebookCell array{percentage: float|null, label: string, state: string}
 * @phpstan-type GradebookRow array{user: array{id: int, name: string, email: string}, status: string, progress: int, cells: array<string, GradebookCell>, average: float|null}
 */
class BuildGradebook
{
    /**
     * Collect every student's quiz and assignment results, in curriculum order.
     *
     * Quizzes use the best finished attempt; assignments count once graded. The average is the mean
     * of the percentages that exist.
     *
     * @return array{columns: list<GradebookColumn>, rows: list<GradebookRow>}
     */
    public function handle(Course $course): array
    {
        $lessons = $course->orderedLessons()
            ->filter(fn (Lesson $lesson): bool => in_array($lesson->type, [LessonType::Quiz, LessonType::Assignment], true))
            ->load(['quiz', 'assignment'])
            ->filter(fn (Lesson $lesson): bool => $lesson->quiz !== null || $lesson->assignment !== null)
            ->values();

        $quizIds = $lessons->pluck('quiz.id')->filter()->all();
        $assignmentIds = $lessons->pluck('assignment.id')->filter()->all();

        $bestPercentages = QuizAttempt::query()
            ->whereIn('quiz_id', $quizIds)
            ->where('status', '!=', QuizAttemptStatus::InProgress)
            ->selectRaw('quiz_id, user_id, max(percentage) as best')
            ->groupBy('quiz_id', 'user_id')
            ->get()
            ->mapWithKeys(fn (QuizAttempt $row): array => ["{$row->quiz_id}:{$row->user_id}" => (float) $row->getAttribute('best')]);

        $submissions = AssignmentSubmission::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->get()
            ->keyBy(fn (AssignmentSubmission $submission): string => "{$submission->assignment_id}:{$submission->user_id}");

        $columns = $lessons->map(fn (Lesson $lesson): array => [
            'key' => "lesson-{$lesson->id}",
            'lesson_id' => $lesson->id,
            'title' => $lesson->title,
            'type' => $lesson->type->value,
            'max' => $lesson->assignment?->max_score,
        ])->all();

        $rows = $course->enrollments()
            ->grantingAccess()
            ->with('user')
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => mb_strtolower($enrollment->user->name))
            ->map(function (Enrollment $enrollment) use ($lessons, $bestPercentages, $submissions): array {
                $cells = [];

                foreach ($lessons as $lesson) {
                    $cells["lesson-{$lesson->id}"] = $lesson->quiz
                        ? $this->quizCell($bestPercentages->get("{$lesson->quiz->id}:{$enrollment->user_id}"))
                        : $this->assignmentCell($submissions->get("{$lesson->assignment?->id}:{$enrollment->user_id}"), (int) $lesson->assignment?->max_score);
                }

                $percentages = array_values(array_filter(
                    array_column($cells, 'percentage'),
                    fn (?float $value): bool => $value !== null,
                ));

                return [
                    'user' => [
                        'id' => $enrollment->user->id,
                        'participant_id' => $enrollment->user->participant_id,
                        'name' => $enrollment->user->name,
                        'email' => $enrollment->user->email,
                    ],
                    'status' => $enrollment->status->label(),
                    'progress' => $enrollment->progress_percent,
                    'cells' => $cells,
                    'average' => $percentages === [] ? null : round(array_sum($percentages) / count($percentages), 1),
                ];
            })
            ->values()
            ->all();

        return ['columns' => array_values($columns), 'rows' => array_values($rows)];
    }

    /**
     * @return GradebookCell
     */
    private function quizCell(?float $best): array
    {
        return $best === null
            ? ['percentage' => null, 'label' => '—', 'state' => 'missing']
            : ['percentage' => $best, 'label' => rtrim(rtrim(number_format($best, 2, '.', ''), '0'), '.').'%', 'state' => 'graded'];
    }

    /**
     * @return GradebookCell
     */
    private function assignmentCell(?AssignmentSubmission $submission, int $maxScore): array
    {
        if ($submission === null) {
            return ['percentage' => null, 'label' => '—', 'state' => 'missing'];
        }

        if ($submission->status !== SubmissionStatus::Graded || $submission->score === null || $maxScore === 0) {
            return ['percentage' => null, 'label' => 'Not graded', 'state' => 'pending'];
        }

        $score = (float) $submission->score;

        return [
            'percentage' => round($score / $maxScore * 100, 2),
            'label' => rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.')."/{$maxScore}",
            'state' => 'graded',
        ];
    }
}
