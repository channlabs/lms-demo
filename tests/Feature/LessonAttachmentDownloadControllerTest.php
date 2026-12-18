<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->published()->create();
    $lesson = Lesson::factory()->for(Section::factory()->for($this->course))->create();
    $this->attachment = LessonAttachment::factory()->for($lesson)->create([
        'name' => 'Modul 1.pdf',
        'path' => UploadedFile::fake()->create('x.pdf')->store('lesson-attachments', 'local'),
    ]);
});

it('downloads the attachment with its original name for the course owner', function () {
    $this->actingAs($this->instructor)
        ->get(route('lesson-attachments.download', $this->attachment))
        ->assertOk()
        ->assertDownload('Modul 1.pdf');
});

it('downloads the attachment for enrolled students', function () {
    $enrollment = Enrollment::factory()->for($this->course)->create();

    $this->actingAs($enrollment->user)
        ->get(route('lesson-attachments.download', $this->attachment))
        ->assertOk();
});

it('forbids users that cannot view the lesson', function () {
    $this->actingAs(User::factory()->student()->create())
        ->get(route('lesson-attachments.download', $this->attachment))
        ->assertForbidden();
});

it('redirects guests to the login page', function () {
    $this->get(route('lesson-attachments.download', $this->attachment))
        ->assertRedirect(route('login'));
});
