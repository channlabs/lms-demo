<?php

namespace App\Http\Requests\Instructor;

use App\Concerns\ResolvesRouteModels;
use App\Enums\LessonType;
use App\Enums\VideoProvider;
use App\Models\Lesson;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLessonRequest extends FormRequest
{
    use ResolvesRouteModels;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->lesson()->course);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:65000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'is_preview' => ['boolean'],
        ];

        if ($this->lesson()->type !== LessonType::Video) {
            return $rules;
        }

        $provider = VideoProvider::tryFrom((string) $this->input('video_provider'));

        return [
            ...$rules,
            'video_provider' => ['required', Rule::enum(VideoProvider::class)],
            'video_url' => [
                Rule::requiredIf($provider !== null && $provider !== VideoProvider::Upload),
                'nullable',
                'url:http,https',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail) use ($provider): void {
                    if ($provider && $provider !== VideoProvider::Upload && Lesson::embedUrlFor($provider, (string) $value) === null) {
                        $fail(__('The :provider video URL is invalid.', ['provider' => $provider->label()]));
                    }
                },
            ],
            'video_file' => [
                Rule::requiredIf($provider === VideoProvider::Upload && $this->lesson()->video_path === null),
                'nullable',
                'file',
                'mimetypes:video/mp4,video/webm',
                'max:512000',
            ],
        ];
    }

    private function lesson(): Lesson
    {
        return $this->routeModel('lesson', Lesson::class);
    }
}
