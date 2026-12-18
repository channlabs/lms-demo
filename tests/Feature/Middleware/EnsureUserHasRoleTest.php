<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'role:instructor,admin'])
        ->get('/_test/role-protected', fn () => 'ok');
});

it('allows users with one of the given roles', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get('/_test/role-protected')
        ->assertOk();
})->with(['instructor', 'admin']);

it('forbids users without one of the given roles', function () {
    $this->actingAs(User::factory()->student()->create())
        ->get('/_test/role-protected')
        ->assertForbidden();
});
