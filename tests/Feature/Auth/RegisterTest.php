<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

/**
 * Build a registration payload that passes validation.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validRegistrationData(array $overrides = []): array
{
    return [
        'name' => 'Ivan',
        'email' => 'ivan@example.com',
        'password' => 'Secret-pass1',
        'password_confirmation' => 'Secret-pass1',
        ...$overrides,
    ];
}

it('returns 201 and logs the user in when the data is valid', function () {
    $response = $this->postJson('/api/v1/register', validRegistrationData());

    $user = User::query()->where('email', 'ivan@example.com')->sole();

    $response->assertCreated()
        ->assertExactJson(['data' => ['id' => $user->id, 'name' => 'Ivan', 'email' => 'ivan@example.com']]);

    $this->assertAuthenticatedAs($user);
});

it('stores the password as a hash', function () {
    $this->postJson('/api/v1/register', validRegistrationData())->assertCreated();

    $user = User::query()->where('email', 'ivan@example.com')->sole();

    expect($user->password)->not->toBe('Secret-pass1')
        ->and(Hash::check('Secret-pass1', $user->password))->toBeTrue();
});

it('dispatches the Registered event for the created user', function () {
    Event::fake([Registered::class]);

    $this->postJson('/api/v1/register', validRegistrationData())->assertCreated();

    $user = User::query()->where('email', 'ivan@example.com')->sole();

    Event::assertDispatched(
        Registered::class,
        fn (Registered $event): bool => $event->user->is($user),
    );
});

it('returns 403 and creates nothing when the user is already authenticated', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/v1/register', validRegistrationData());

    $response->assertForbidden();

    $this->assertDatabaseCount('users', 1);
    $this->assertAuthenticatedAs($user);
});

it('returns 422 and creates nothing when the payload is empty', function () {
    $response = $this->postJson('/api/v1/register', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name' => 'The name field is required.',
            'email' => 'The email field is required.',
            'password' => 'The password field is required.',
        ]);

    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
});

it('returns 422 when the email is already taken', function () {
    User::factory()->create(['email' => 'ivan@example.com']);

    $response = $this->postJson('/api/v1/register', validRegistrationData());

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);

    $this->assertDatabaseCount('users', 1);
    $this->assertGuest();
});

it('returns 422 when the email is not a valid address', function () {
    $response = $this->postJson('/api/v1/register', validRegistrationData(['email' => 'not-an-email']));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'The email field must be a valid email address.']);

    $this->assertDatabaseCount('users', 0);
});

it('returns 422 when the password is invalid', function (array $passwordFields, string $message) {
    $response = $this->postJson('/api/v1/register', validRegistrationData($passwordFields));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => $message]);

    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
})->with([
    'shorter than 8 characters' => [
        ['password' => 'Short1', 'password_confirmation' => 'Short1'],
        'The password field must be at least 8 characters.',
    ],
    'without mixed case' => [
        ['password' => 'lowercase-only', 'password_confirmation' => 'lowercase-only'],
        'The password field must contain at least one uppercase and one lowercase letter.',
    ],
    'confirmation does not match' => [
        ['password_confirmation' => 'Another-pass1'],
        'The password field confirmation does not match.',
    ],
]);
