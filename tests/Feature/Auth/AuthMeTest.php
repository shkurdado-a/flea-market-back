<?php

use App\Models\User;

it('returns 401 when the user is not authenticated', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('returns only the id, name and email of the authenticated user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/v1/me');

    $response->assertOk()
        ->assertExactJson(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]]);
});

it('returns 401 to a client that does not ask for JSON', function () {
    $this->get('/api/v1/me')->assertUnauthorized();
});
