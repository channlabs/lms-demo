<?php

namespace App\Models;

use App\Enums\QuizAttemptStatus;
use Carbon\CarbonInterface;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $lesson_id
 * @property string|null $instructions
 * @property int|null $time_limit_minutes
 * @property int|null $max_attempts
 * @property int $passing_score
 * @property bool $shuffle_questions
 * @property bool $show_answers
 * @property bool $is_required
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'instructions',
    'time_limit_minutes',
    'max_attempts',
    'passing_score',
    'shuffle_questions',
    'show_answers',
    'is_required',
])]
class Quiz extends Model
{
    /** @use HasFactory<QuizFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'passing_score' => 70,
        'shuffle_questions' => false,
        'show_answers' => true,
        'is_required' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'time_limit_minutes' => 'integer',
            'max_attempts' => 'integer',
            'passing_score' => 'integer',
            'shuffle_questions' => 'boolean',
            'show_answers' => 'boolean',
            'is_required' => 'boolean',
        ];
    }

    /**
     * Whether answers have been recorded, which freezes the answer key to keep grades consistent.
     */
    public function hasAttempts(): bool
    {
        return $this->attempts()->exists();
    }

    /**
     * Number of finished attempts the user has used.
     */
    public function usedAttemptsBy(User $user): int
    {
        return $this->attempts()
            ->whereBelongsTo($user)
            ->where('status', '!=', QuizAttemptStatus::InProgress)
            ->count();
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
