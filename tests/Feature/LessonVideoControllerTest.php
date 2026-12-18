<?php

use App\Enums\VideoProvider;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->course = Course::factory()->published()->create();
    $this->lesson = Lesson::factory()->for(Section::factory()->for($this->course))->video()->create([
        'video_provider' => VideoProvider::Upload,
        'video_url' => null,
        'video_path' => UploadedFile::fake()->create('lesson.mp4', 10, 'video/mp4')->store('lesson-videos', 'local'),
    ]);
});

it('streams the uploaded video to enrolled students', function () {
    $enrollment = Enrollment::factory()->for($this->course)->create();

    $this->actingAs($enrollment->user)
        ->get(route('lesson-videos.show', $this->lesson))
        ->assertOk();
});

it('forbids students that are not enrolled', function () {
    $this->actingAs(User::factory()->student()->create())
        ->get(route('lesson-videos.show', $this->lesson))
        ->assertForbidden();
});

it('returns 404 when the lesson has no uploaded video', function () {
    $lesson = Lesson::factory()->for(Section::factory()->for($this->course))->video()->create();

    $this->actingAs($this->course->instructor)
        ->get(route('lesson-videos.show', $lesson))
        ->assertNotFound();
});
