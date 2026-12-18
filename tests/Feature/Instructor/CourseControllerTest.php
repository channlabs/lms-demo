<?php

use App\Enums\CourseStatus;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
});

function validCoursePayload(array $overrides = []): array
{
    return [
        'title' => 'Web Programming Basics',
        'summary' => 'Learn HTML, CSS, and JavaScript.',
        'description' => '<p>Deskripsi</p>',
        'level' => 'beginner',
        'language' => 'id',
        'visibility' => 'public',
        'is_sequential' => '0',
        ...$overrides,
    ];
}

describe('index', function () {
    it('lists only the courses taught by the current instructor', function () {
        $own = Course::factory()->for($this->instructor, 'instructor')->create(['category_id' => null]);
        Course::factory()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('instructor/courses/index')
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $own->id)
                ->where('courses.data.0.category', null));
    });

    it('lists every course with its instructor to administrators', function () {
        Course::factory()->for($this->instructor, 'instructor')->create();
        Course::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('instructor.courses.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scope', 'platform')
                ->has('courses.data', 2)
                ->has('courses.data.0.instructor.name'));
    });

    it('filters courses by status', function () {
        Course::factory()->for($this->instructor, 'instructor')->create();
        $published = Course::factory()->for($this->instructor, 'instructor')->published()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.index', ['status' => 'published']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $published->id));
    });

    it('forbids students', function () {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('instructor.courses.index'))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('creates a draft course owned by the instructor', function () {
        Storage::fake('public');

        $response = $this->actingAs($this->instructor)->post(route('instructor.courses.store'), validCoursePayload([
            'thumbnail' => UploadedFile::fake()->image('cover.jpg', 1280, 720),
        ]));

        $course = Course::sole();

        $response->assertRedirect(route('instructor.courses.curriculum.edit', $course));
        expect($course)
            ->instructor_id->toBe($this->instructor->id)
            ->status->toBe(CourseStatus::Draft)
            ->slug->toBe('web-programming-basics')
            ->enroll_code->toMatch('/^[A-Z2-9]{8}$/');
        Storage::disk('public')->assertExists($course->thumbnail_path);
    });

    it('requires a title, level, language and visibility', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.store'), [])
            ->assertSessionHasErrors(['title', 'level', 'language', 'visibility']);
    });

    it('rejects an end date before the start date', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.store'), validCoursePayload([
                'starts_at' => '2026-11-10 08:00',
                'ends_at' => '2026-11-01 08:00',
            ]))
            ->assertSessionHasErrors('ends_at');
    });

    it('strips unsafe html from the description', function () {
        $this->actingAs($this->instructor)->post(route('instructor.courses.store'), validCoursePayload([
            'description' => '<p onclick="steal()">Hello</p><script>alert(1)</script>',
        ]));

        expect(Course::sole()->description)->toBe('<p>Hello</p>');
    });
});

describe('edit', function () {
    it('forbids instructors that do not own the course', function () {
        $course = Course::factory()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.edit', $course))
            ->assertForbidden();
    });

    it('lets administrators open any course', function () {
        $course = Course::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('instructor.courses.edit', $course))
            ->assertInertia(fn (Assert $page) => $page
                ->component('instructor/courses/edit')
                ->where('course.id', $course->id));
    });
});

describe('update', function () {
    it('updates the course settings', function () {
        $course = Course::factory()->for($this->instructor, 'instructor')->create();
        $category = Category::factory()->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.courses.update', $course), validCoursePayload([
                'title' => 'New Title',
                'category_id' => $category->id,
                'is_sequential' => '1',
            ]))
            ->assertRedirect(route('instructor.courses.edit', $course));

        expect($course->fresh())
            ->title->toBe('New Title')
            ->category_id->toBe($category->id)
            ->is_sequential->toBeTrue();
    });

    it('stores a schedule sent with a timezone offset as the same moments', function () {
        $course = Course::factory()->for($this->instructor, 'instructor')->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.courses.update', $course), validCoursePayload([
                'starts_at' => '2026-11-01T01:00:00.000Z',
                'ends_at' => '2026-12-01T09:00:00+08:00',
            ]))
            ->assertSessionHasNoErrors();

        expect($course->fresh())
            ->starts_at->equalTo(Date::parse('2026-11-01T01:00:00Z'))->toBeTrue()
            ->ends_at->equalTo(Date::parse('2026-12-01T01:00:00Z'))->toBeTrue();
    });

    it('replaces the stored thumbnail', function () {
        Storage::fake('public');
        $course = Course::factory()->for($this->instructor, 'instructor')->create([
            'thumbnail_path' => UploadedFile::fake()->image('old.jpg')->store('course-thumbnails', 'public'),
        ]);
        $oldPath = $course->thumbnail_path;

        $this->actingAs($this->instructor)->put(route('instructor.courses.update', $course), validCoursePayload([
            'thumbnail' => UploadedFile::fake()->image('new.jpg'),
        ]));

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($course->fresh()->thumbnail_path);
    });

    it('removes the thumbnail when requested', function () {
        Storage::fake('public');
        $course = Course::factory()->for($this->instructor, 'instructor')->create([
            'thumbnail_path' => UploadedFile::fake()->image('old.jpg')->store('course-thumbnails', 'public'),
        ]);
        $oldPath = $course->thumbnail_path;

        $this->actingAs($this->instructor)->put(route('instructor.courses.update', $course), validCoursePayload([
            'remove_thumbnail' => '1',
        ]));

        Storage::disk('public')->assertMissing($oldPath);
        expect($course->fresh()->thumbnail_path)->toBeNull();
    });

    it('forbids instructors that do not own the course', function () {
        $course = Course::factory()->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.courses.update', $course), validCoursePayload())
            ->assertForbidden();
    });
});

describe('destroy', function () {
    it('soft deletes the course', function () {
        $course = Course::factory()->for($this->instructor, 'instructor')->create();

        $this->actingAs($this->instructor)
            ->delete(route('instructor.courses.destroy', $course))
            ->assertRedirect(route('instructor.courses.index'));

        $this->assertSoftDeleted($course);
    });

    it('forbids instructors that do not own the course', function () {
        $course = Course::factory()->create();

        $this->actingAs($this->instructor)
            ->delete(route('instructor.courses.destroy', $course))
            ->assertForbidden();

        $this->assertNotSoftDeleted($course);
    });
});
