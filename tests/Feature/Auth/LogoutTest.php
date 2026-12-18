<?php

use App\Models\User;

it('returns 204 and logs the user out', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/v1/logout');

    $response->assertNoContent();

    $this->assertGuest();
});

it('returns 401 when the user is not authenticated', function () {
    $this->postJson('/api/v1/logout')->assertUnauthorized();
});
