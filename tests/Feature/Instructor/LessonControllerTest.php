<?php

use App\Enums\LessonType;
use App\Enums\VideoProvider;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->create();
    $this->section = Section::factory()->for($this->course)->create();
});

describe('store', function () {
    it('appends a lesson to the section and opens its editor', function () {
        Lesson::factory()->for($this->section)->create(['position' => 1]);

        $response = $this->actingAs($this->instructor)
            ->post(route('instructor.sections.lessons.store', $this->section), [
                'title' => 'What is HTML?',
                'type' => 'video',
            ]);

        $lesson = Lesson::latest('id')->first();

        $response->assertRedirect(route('instructor.lessons.edit', $lesson));
        expect($lesson)
            ->course_id->toBe($this->course->id)
            ->type->toBe(LessonType::Video)
            ->position->toBe(2);
    });

    it('rejects unknown lesson types', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.sections.lessons.store', $this->section), [
                'title' => 'Podcast',
                'type' => 'podcast',
            ])
            ->assertSessionHasErrors('type');
    });

    it('creates an assignment for assignment lessons', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.sections.lessons.store', $this->section), [
                'title' => 'Section 1 Assignment',
                'type' => 'assignment',
            ]);

        expect(Lesson::latest('id')->first()->assignment)
            ->not->toBeNull()
            ->max_score->toBe(100);
    });

    it('creates a quiz with default settings for quiz lessons', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.sections.lessons.store', $this->section), [
                'title' => 'Section 1 Quiz',
                'type' => 'quiz',
            ]);

        expect(Lesson::latest('id')->first()->quiz)
            ->not->toBeNull()
            ->passing_score->toBe(70)
            ->is_required->toBeTrue();
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('instructor.sections.lessons.store', $this->section), [
                'title' => 'X',
                'type' => 'text',
            ])
            ->assertForbidden();
    });
});

describe('edit', function () {
    it('renders the lesson editor', function () {
        $lesson = Lesson::factory()->for($this->section)->video()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.lessons.edit', $lesson))
            ->assertInertia(fn (Assert $page) => $page
                ->component('instructor/lessons/edit')
                ->where('lesson.id', $lesson->id)
                ->where('lesson.video_embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
                ->where('course.id', $this->course->id));
    });
});

describe('update', function () {
    it('updates a text lesson and sanitizes its content', function () {
        $lesson = Lesson::factory()->for($this->section)->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.lessons.update', $lesson), [
                'title' => 'New Title',
                'content' => '<h2>Lesson</h2><img src=x onerror=alert(1)>',
                'duration_minutes' => 15,
                'is_preview' => '1',
            ])
            ->assertRedirect(route('instructor.lessons.edit', $lesson));

        expect($lesson->fresh())
            ->title->toBe('New Title')
            ->content->toBe('<h2>Lesson</h2>')
            ->duration_minutes->toBe(15)
            ->is_preview->toBeTrue();
    });

    it('requires a valid video url for external providers', function () {
        $lesson = Lesson::factory()->for($this->section)->video()->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.lessons.update', $lesson), [
                'title' => 'Video',
                'video_provider' => 'youtube',
                'video_url' => 'https://example.com/video',
            ])
            ->assertSessionHasErrors(['video_url' => 'The YouTube video URL is invalid.']);
    });

    it('stores an uploaded video privately and clears the external url', function () {
        Storage::fake('local');
        $lesson = Lesson::factory()->for($this->section)->video()->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.lessons.update', $lesson), [
                'title' => 'Video',
                'video_provider' => 'upload',
                'video_file' => UploadedFile::fake()->create('lesson.mp4', 1024, 'video/mp4'),
            ])
            ->assertSessionHasNoErrors();

        $lesson->refresh();
        expect($lesson)
            ->video_provider->toBe(VideoProvider::Upload)
            ->video_url->toBeNull();
        Storage::disk('local')->assertExists($lesson->video_path);
    });

    it('requires a file when switching to an uploaded video', function () {
        $lesson = Lesson::factory()->for($this->section)->video()->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.lessons.update', $lesson), [
                'title' => 'Video',
                'video_provider' => 'upload',
            ])
            ->assertSessionHasErrors('video_file');
    });

    it('deletes the stored video when switching back to an external url', function () {
        Storage::fake('local');
        $path = UploadedFile::fake()->create('lesson.mp4', 10, 'video/mp4')->store('lesson-videos', 'local');
        $lesson = Lesson::factory()->for($this->section)->video()->create([
            'video_provider' => VideoProvider::Upload,
            'video_url' => null,
            'video_path' => $path,
        ]);

        $this->actingAs($this->instructor)
            ->put(route('instructor.lessons.update', $lesson), [
                'title' => 'Video',
                'video_provider' => 'vimeo',
                'video_url' => 'https://vimeo.com/76979871',
            ])
            ->assertSessionHasNoErrors();

        expect($lesson->fresh()->video_path)->toBeNull();
        Storage::disk('local')->assertMissing($path);
    });
});

describe('destroy', function () {
    it('deletes the lesson and returns to the curriculum', function () {
        $lesson = Lesson::factory()->for($this->section)->create();

        $this->actingAs($this->instructor)
            ->delete(route('instructor.lessons.destroy', $lesson))
            ->assertRedirect(route('instructor.courses.curriculum.edit', $this->course));

        $this->assertModelMissing($lesson);
    });

    it('forbids instructors that do not own the course', function () {
        $lesson = Lesson::factory()->for($this->section)->create();

        $this->actingAs(User::factory()->instructor()->create())
            ->delete(route('instructor.lessons.destroy', $lesson))
            ->assertForbidden();

        $this->assertModelExists($lesson);
    });
});
