<?php

namespace App\Concerns;

use App\Enums\CourseLevel;
use App\Enums\CourseVisibility;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait CourseValidationRules
{
    /**
     * Get the validation rules used to validate course settings.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function courseRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', Rule::exists(Category::class, 'id')],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:65000'],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'language' => ['required', 'string', Rule::in(['id', 'en'])],
            'visibility' => ['required', Rule::enum(CourseVisibility::class)],
            'is_sequential' => ['boolean'],
            'max_students' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
