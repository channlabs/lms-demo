<?php

namespace App\Models;

use App\Enums\QuizAttemptStatus;
use Carbon\CarbonInterface;
use Database\Factories\QuizAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $quiz_id
 * @property int $user_id
 * @property int $attempt_number
 * @property QuizAttemptStatus $status
 * @property list<int> $question_ids
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $expires_at
 * @property CarbonInterface|null $submitted_at
 * @property string|null $score
 * @property string|null $max_score
 * @property string|null $percentage
 * @property bool|null $is_passed
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['attempt_number', 'status', 'question_ids', 'started_at', 'expires_at'])]
class QuizAttempt extends Model
{
    /** @use HasFactory<QuizAttemptFactory> */
    use HasFactory;

    /**
     * Answers arriving this long after the deadline are still accepted (network latency).
     */
    public const int GRACE_SECONDS = 30;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => QuizAttemptStatus::class,
            'question_ids' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    public function isInProgress(): bool
    {
        return $this->status === QuizAttemptStatus::InProgress;
    }

    /**
     * Whether the time limit (plus grace period) has run out.
     */
    public function isPastDeadline(): bool
    {
        return $this->expires_at !== null
            && now()->greaterThan($this->expires_at->addSeconds(self::GRACE_SECONDS));
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<QuizAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
