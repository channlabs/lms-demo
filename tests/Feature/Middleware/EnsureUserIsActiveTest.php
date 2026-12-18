<?php

use App\Models\User;

it('logs out deactivated users and redirects them to the login page', function () {
    $this->actingAs(User::factory()->inactive()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your account has been deactivated. Please contact an administrator.');

    $this->assertGuest();
});
