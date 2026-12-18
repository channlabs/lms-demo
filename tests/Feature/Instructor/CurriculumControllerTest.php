<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->create();
});

it('shows sections and lessons in curriculum order', function () {
    $second = Section::factory()->for($this->course)->create(['position' => 2]);
    $first = Section::factory()->for($this->course)->create(['position' => 1]);
    Lesson::factory()->for($first)->create(['position' => 2, 'title' => 'B']);
    Lesson::factory()->for($first)->create(['position' => 1, 'title' => 'A']);

    $this->actingAs($this->instructor)
        ->get(route('instructor.courses.curriculum.edit', $this->course))
        ->assertInertia(fn (Assert $page) => $page
            ->component('instructor/courses/curriculum')
            ->where('course.sections.0.id', $first->id)
            ->where('course.sections.1.id', $second->id)
            ->where('course.sections.0.lessons.0.title', 'A')
            ->where('course.sections.0.lessons.1.title', 'B')
            ->has('lessonTypes', 5));
});

it('reorders sections and moves lessons between sections', function () {
    $sectionA = Section::factory()->for($this->course)->create(['position' => 1]);
    $sectionB = Section::factory()->for($this->course)->create(['position' => 2]);
    $lesson1 = Lesson::factory()->for($sectionA)->create(['position' => 1]);
    $lesson2 = Lesson::factory()->for($sectionA)->create(['position' => 2]);

    $this->actingAs($this->instructor)
        ->put(route('instructor.courses.curriculum.update', $this->course), [
            'sections' => [
                ['id' => $sectionB->id, 'lessons' => [$lesson2->id]],
                ['id' => $sectionA->id, 'lessons' => [$lesson1->id]],
            ],
        ])
        ->assertRedirect();

    expect($sectionB->fresh()->position)->toBe(1)
        ->and($sectionA->fresh()->position)->toBe(2)
        ->and($lesson2->fresh())->section_id->toBe($sectionB->id)->position->toBe(1)
        ->and($lesson1->fresh())->section_id->toBe($sectionA->id)->position->toBe(1);
});

it('rejects sections and lessons from another course', function () {
    $section = Section::factory()->for($this->course)->create();
    $foreignSection = Section::factory()->create();
    $foreignLesson = Lesson::factory()->for($foreignSection)->create();

    $this->actingAs($this->instructor)
        ->put(route('instructor.courses.curriculum.update', $this->course), [
            'sections' => [
                ['id' => $section->id, 'lessons' => [$foreignLesson->id]],
                ['id' => $foreignSection->id, 'lessons' => []],
            ],
        ])
        ->assertSessionHasErrors(['sections.0.lessons.0', 'sections.1.id']);

    expect($foreignLesson->fresh()->section_id)->toBe($foreignSection->id);
});

it('forbids instructors that do not own the course', function () {
    $this->actingAs(User::factory()->instructor()->create())
        ->get(route('instructor.courses.curriculum.edit', $this->course))
        ->assertForbidden();
});
