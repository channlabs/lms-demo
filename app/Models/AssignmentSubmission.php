<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Carbon\CarbonInterface;
use Database\Factories\AssignmentSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $assignment_id
 * @property int $user_id
 * @property string|null $text_content
 * @property string|null $file_path
 * @property string|null $file_name
 * @property SubmissionStatus $status
 * @property bool $is_late
 * @property CarbonInterface $submitted_at
 * @property string|null $score
 * @property string|null $feedback
 * @property int|null $graded_by
 * @property CarbonInterface|null $graded_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['text_content', 'file_path', 'file_name', 'status', 'is_late', 'submitted_at', 'score', 'feedback', 'graded_at'])]
class AssignmentSubmission extends Model
{
    /** @use HasFactory<AssignmentSubmissionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'is_late' => 'boolean',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'graded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (AssignmentSubmission $submission): void {
            if ($submission->file_path) {
                Storage::disk('local')->delete($submission->file_path);
            }
        });
    }

    /**
     * Students may replace their work until it has been graded.
     */
    public function canBeReplaced(): bool
    {
        return $this->status !== SubmissionStatus::Graded;
    }

    /**
     * @return BelongsTo<Assignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
