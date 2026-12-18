<?php

use App\Models\User;

it('returns 200 with the user and logs them in when the credentials are valid', function () {
    $user = User::factory()->create(['password' => 'Secret-pass1']);

    $response = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'Secret-pass1']);

    $response->assertOk()
        ->assertExactJson(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]]);

    $this->assertAuthenticatedAs($user);
});

it('returns 422 and stays a guest when the password is wrong', function () {
    $user = User::factory()->create(['password' => 'Secret-pass1']);

    $response = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'Wrong-pass1']);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

it('returns 422 with the same message when the email is not registered', function () {
    $response = $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'Secret-pass1']);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

it('returns 422 when the payload is empty', function () {
    $response = $this->postJson('/api/v1/login', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'The email field is required.',
            'password' => 'The password field is required.',
        ]);
});

it('returns 429 after five failed attempts, even with the correct password', function () {
    $user = User::factory()->create(['password' => 'Secret-pass1']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'Wrong-pass1'])
            ->assertUnprocessable();
    }

    $response = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'Secret-pass1']);

    $response->assertTooManyRequests();

    $this->assertGuest();
});
