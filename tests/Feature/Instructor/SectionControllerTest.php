<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->create();
});

it('appends a new section after the existing ones', function () {
    Section::factory()->for($this->course)->create(['position' => 3]);

    $this->actingAs($this->instructor)
        ->post(route('instructor.courses.sections.store', $this->course), ['title' => 'Introduction'])
        ->assertRedirect();

    expect($this->course->sections()->where('title', 'Introduction')->sole()->position)->toBe(4);
});

it('requires a title', function () {
    $this->actingAs($this->instructor)
        ->post(route('instructor.courses.sections.store', $this->course), [])
        ->assertSessionHasErrors('title');
});

it('renames a section', function () {
    $section = Section::factory()->for($this->course)->create();

    $this->actingAs($this->instructor)
        ->put(route('instructor.sections.update', $section), ['title' => 'New Section'])
        ->assertRedirect();

    expect($section->fresh()->title)->toBe('New Section');
});

it('deletes a section with its lessons and their files', function () {
    Storage::fake('local');
    $section = Section::factory()->for($this->course)->create();
    $lesson = Lesson::factory()->for($section)->create();
    $path = UploadedFile::fake()->create('module.pdf')->store('lesson-attachments', 'local');
    LessonAttachment::factory()->for($lesson)->create(['path' => $path]);

    $this->actingAs($this->instructor)
        ->delete(route('instructor.sections.destroy', $section))
        ->assertRedirect();

    $this->assertModelMissing($section);
    $this->assertModelMissing($lesson);
    Storage::disk('local')->assertMissing($path);
});

it('forbids instructors that do not own the course', function (string $method, string $route) {
    $section = Section::factory()->for($this->course)->create();
    $parameter = $route === 'instructor.courses.sections.store' ? $this->course : $section;

    $this->actingAs(User::factory()->instructor()->create())
        ->{$method}(route($route, $parameter), ['title' => 'X'])
        ->assertForbidden();
})->with([
    ['post', 'instructor.courses.sections.store'],
    ['put', 'instructor.sections.update'],
    ['delete', 'instructor.sections.destroy'],
]);
