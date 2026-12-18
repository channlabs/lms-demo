<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($this->instructor, 'instructor')->create();
    $this->lesson = Lesson::factory()->for(Section::factory()->for($course))->create();
});

it('uploads an attachment to private storage', function () {
    $this->actingAs($this->instructor)
        ->post(route('instructor.lessons.attachments.store', $this->lesson), [
            'file' => UploadedFile::fake()->create('module.pdf', 200, 'application/pdf'),
        ])
        ->assertRedirect();

    $attachment = $this->lesson->attachments()->sole();

    expect($attachment)
        ->name->toBe('module.pdf')
        ->mime_type->toBe('application/pdf');
    Storage::disk('local')->assertExists($attachment->path);
});

it('rejects file types that are not allowed', function () {
    $this->actingAs($this->instructor)
        ->post(route('instructor.lessons.attachments.store', $this->lesson), [
            'file' => UploadedFile::fake()->create('script.exe', 10),
        ])
        ->assertSessionHasErrors('file');
});

it('deletes an attachment and its file', function () {
    $path = UploadedFile::fake()->create('module.pdf')->store('lesson-attachments', 'local');
    $attachment = LessonAttachment::factory()->for($this->lesson)->create(['path' => $path]);

    $this->actingAs($this->instructor)
        ->delete(route('instructor.attachments.destroy', $attachment))
        ->assertRedirect();

    $this->assertModelMissing($attachment);
    Storage::disk('local')->assertMissing($path);
});

it('forbids instructors that do not own the course', function () {
    $attachment = LessonAttachment::factory()->for($this->lesson)->create();

    $this->actingAs(User::factory()->instructor()->create())
        ->delete(route('instructor.attachments.destroy', $attachment))
        ->assertForbidden();
});
