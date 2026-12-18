<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    Gate::define('test-ability', fn (User $user): bool => false);
});

test('administrators are granted every ability', function () {
    expect(Gate::forUser(User::factory()->admin()->create())->allows('test-ability'))->toBeTrue();
});

test('non-administrators fall through to the ability definition', function (string $state) {
    expect(Gate::forUser(User::factory()->{$state}()->create())->allows('test-ability'))->toBeFalse();
})->with(['instructor', 'student']);
