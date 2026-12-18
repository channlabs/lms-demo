<?php

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->course = Course::factory()->published()->create();
    $this->student = User::factory()->student()->create();
});

describe('store', function () {
    it('saves the review of a student with at least half of the course done', function () {
        Enrollment::factory()->for($this->student)->for($this->course)->create(['progress_percent' => 50]);

        $this->actingAs($this->student)
            ->post(route('reviews.store', $this->course->slug), ['rating' => 4, 'body' => '  The lessons are clear.  '])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Thank you for your review.');

        expect(CourseReview::sole())
            ->rating->toBe(4)
            ->body->toBe('The lessons are clear.')
            ->user_id->toBe($this->student->id);
    });

    it('updates the existing review instead of adding another', function () {
        Enrollment::factory()->for($this->student)->for($this->course)->completed()->create();
        CourseReview::factory()->for($this->course)->for($this->student)->create(['rating' => 2]);

        $this->actingAs($this->student)
            ->post(route('reviews.store', $this->course->slug), ['rating' => 5])
            ->assertSessionHasNoErrors();

        expect(CourseReview::sole())
            ->rating->toBe(5)
            ->body->toBeNull();
    });

    it('rejects ratings outside 1 to 5', function (mixed $rating) {
        Enrollment::factory()->for($this->student)->for($this->course)->completed()->create();

        $this->actingAs($this->student)
            ->post(route('reviews.store', $this->course->slug), ['rating' => $rating])
            ->assertSessionHasErrors(['rating' => 'Choose a rating from 1 to 5 stars.']);
    })->with([0, 6, null]);

    it('forbids students below the progress threshold or without access', function (array $enrollment) {
        Enrollment::factory()->for($this->student)->for($this->course)->create($enrollment);

        $this->actingAs($this->student)
            ->post(route('reviews.store', $this->course->slug), ['rating' => 5])
            ->assertForbidden();

        expect(CourseReview::count())->toBe(0);
    })->with([
        'progress 49%' => [['progress_percent' => 49]],
        'dropped' => [['status' => 'dropped', 'progress_percent' => 80]],
    ]);

    it('forbids students that are not enrolled', function () {
        $this->actingAs($this->student)
            ->post(route('reviews.store', $this->course->slug), ['rating' => 5])
            ->assertForbidden();
    });
});

describe('destroy', function () {
    it('lets students delete their own review only', function () {
        $own = CourseReview::factory()->for($this->course)->for($this->student)->create();
        $other = CourseReview::factory()->for($this->course)->create();

        $this->actingAs($this->student)
            ->delete(route('reviews.destroy', $other))
            ->assertForbidden();

        $this->actingAs($this->student)
            ->delete(route('reviews.destroy', $own))
            ->assertRedirect();

        expect(CourseReview::pluck('id')->all())->toBe([$other->id]);
    });
});

describe('catalog', function () {
    it('shows the average rating and the review eligibility', function () {
        CourseReview::factory()->for($this->course)->create(['rating' => 5]);
        CourseReview::factory()->for($this->course)->create(['rating' => 4]);
        CourseReview::factory()->for($this->course)->create(['rating' => 4]);
        Enrollment::factory()->for($this->student)->for($this->course)->create(['progress_percent' => 20]);

        $this->actingAs($this->student)
            ->get(route('catalog.show', $this->course->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->where('course.rating_average', 4.3)
                ->where('course.reviews_count', 3)
                ->where('myReview', null)
                ->where('reviewEligibility', ['allowed' => false, 'reason' => 'Complete at least 50% of the course to leave a review.'])
                ->missing('reviews')
                ->loadDeferredProps(fn (Assert $reload) => $reload->has('reviews', 3)));
    });

    it('lists the average rating in the catalog', function () {
        CourseReview::factory()->for($this->course)->create(['rating' => 3]);

        $this->get(route('catalog.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('courses.data.0.rating_average', 3)
                ->where('courses.data.0.reviews_count', 1));
    });
});
