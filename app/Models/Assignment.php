<?php

namespace App\Models;

use App\Casts\SanitizedHtml;
use App\Enums\SubmissionType;
use Carbon\CarbonInterface;
use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $lesson_id
 * @property string|null $instructions
 * @property CarbonInterface|null $due_at
 * @property int $max_score
 * @property SubmissionType $submission_type
 * @property list<string>|null $allowed_extensions
 * @property int $max_file_size_kb
 * @property bool $allow_late
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'instructions',
    'due_at',
    'max_score',
    'submission_type',
    'allowed_extensions',
    'max_file_size_kb',
    'allow_late',
])]
class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    /**
     * Extensions accepted when the instructor does not restrict them.
     *
     * @var list<string>
     */
    public const array DEFAULT_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'jpg', 'jpeg', 'png', 'txt'];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'max_score' => 100,
        'submission_type' => 'file',
        'max_file_size_kb' => 10240,
        'allow_late' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'instructions' => SanitizedHtml::class,
            'due_at' => 'datetime',
            'max_score' => 'integer',
            'submission_type' => SubmissionType::class,
            'allowed_extensions' => 'array',
            'max_file_size_kb' => 'integer',
            'allow_late' => 'boolean',
        ];
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }

    public function acceptsFile(): bool
    {
        return $this->submission_type !== SubmissionType::Text;
    }

    public function acceptsText(): bool
    {
        return $this->submission_type !== SubmissionType::File;
    }

    /**
     * @return list<string>
     */
    public function acceptedExtensions(): array
    {
        return $this->allowed_extensions ?: self::DEFAULT_EXTENSIONS;
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return HasMany<AssignmentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
