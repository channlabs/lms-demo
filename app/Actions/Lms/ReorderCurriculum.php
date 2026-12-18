<?php

namespace App\Actions\Lms;

use App\Models\Course;
use Illuminate\Support\Facades\DB;

class ReorderCurriculum
{
    /**
     * Persist section order and lesson order, moving lessons between sections when needed.
     *
     * The ids must already be validated as belonging to the course.
     *
     * @param  list<array{id: int, lessons: list<int>}>  $sections
     */
    public function handle(Course $course, array $sections): void
    {
        DB::transaction(function () use ($course, $sections): void {
            foreach ($sections as $sectionIndex => $section) {
                $course->sections()
                    ->whereKey($section['id'])
                    ->update(['position' => $sectionIndex + 1]);

                foreach ($section['lessons'] as $lessonIndex => $lessonId) {
                    $course->lessons()
                        ->whereKey($lessonId)
                        ->update([
                            'section_id' => $section['id'],
                            'position' => $lessonIndex + 1,
                        ]);
                }
            }
        });
    }
}
