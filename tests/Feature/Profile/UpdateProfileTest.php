<?php

use App\Models\User;

it('returns 401 when the user is not authenticated', function () {
    $this->putJson('/api/v1/profile', ['name' => 'Ivan', 'email' => 'ivan@example.com'])
        ->assertUnauthorized();
});

it('returns 200 and saves the new name and email', function () {
    $user = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.com']);

    $response = $this->actingAs($user)
        ->putJson('/api/v1/profile', ['name' => 'Ivan', 'email' => 'ivan@example.com']);

    $response->assertOk()
        ->assertExactJson(['data' => ['id' => $user->id, 'name' => 'Ivan', 'email' => 'ivan@example.com']]);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Ivan', 'email' => 'ivan@example.com']);
});

it('returns 200 when the user keeps their own email', function () {
    $user = User::factory()->create(['email' => 'ivan@example.com']);

    $response = $this->actingAs($user)
        ->putJson('/api/v1/profile', ['name' => 'Ivan', 'email' => 'ivan@example.com']);

    $response->assertOk();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Ivan']);
});

it('returns 422 and changes nothing when the payload is empty', function () {
    $user = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.com']);

    $response = $this->actingAs($user)->putJson('/api/v1/profile', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name' => 'The name field is required.',
            'email' => 'The email field is required.',
        ]);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Old Name', 'email' => 'old@example.com']);
});

it('returns 422 when the email belongs to another user', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create(['email' => 'old@example.com']);

    $response = $this->actingAs($user)
        ->putJson('/api/v1/profile', ['name' => 'Ivan', 'email' => 'taken@example.com']);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'old@example.com']);
});

it('returns 422 when the email is not a valid address', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);

    $response = $this->actingAs($user)
        ->putJson('/api/v1/profile', ['name' => 'Ivan', 'email' => 'not-an-email']);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'The email field must be a valid email address.']);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'old@example.com']);
});
