<?php

use App\Models\Course;
use App\Models\User;

test('only instructors and administrators can create courses', function (string $state, bool $allowed) {
    expect(User::factory()->{$state}()->create()->can('create', Course::class))->toBe($allowed);
})->with([
    ['admin', true],
    ['instructor', true],
    ['student', false],
]);

test('only the owning instructor and administrators can manage a course', function (string $ability) {
    $owner = User::factory()->instructor()->create();
    $course = Course::factory()->for($owner, 'instructor')->create();

    expect($owner->can($ability, $course))->toBeTrue()
        ->and(User::factory()->admin()->create()->can($ability, $course))->toBeTrue()
        ->and(User::factory()->instructor()->create()->can($ability, $course))->toBeFalse()
        ->and(User::factory()->student()->create()->can($ability, $course))->toBeFalse();
})->with(['update', 'delete']);
