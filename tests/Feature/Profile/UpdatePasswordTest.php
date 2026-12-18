<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Build a password-change payload that passes validation for a user whose password is "Secret-pass1".
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validPasswordChangeData(array $overrides = []): array
{
    return [
        'current_password' => 'Secret-pass1',
        'password' => 'Another-pass2',
        'password_confirmation' => 'Another-pass2',
        ...$overrides,
    ];
}

it('returns 401 when the user is not authenticated', function () {
    $this->putJson('/api/v1/profile/password', validPasswordChangeData())->assertUnauthorized();
});

it('returns 204 and stores the new password as a hash', function () {
    $user = User::factory()->create(['password' => 'Secret-pass1']);

    $response = $this->actingAs($user)->putJson('/api/v1/profile/password', validPasswordChangeData());

    $response->assertNoContent();

    $storedPassword = $user->fresh()->password;

    expect($storedPassword)->not->toBe('Another-pass2')
        ->and(Hash::check('Another-pass2', $storedPassword))->toBeTrue();
});

it('returns 422 and keeps the old password when the current password is wrong', function () {
    $user = User::factory()->create(['password' => 'Secret-pass1']);

    $response = $this->actingAs($user)
        ->putJson('/api/v1/profile/password', validPasswordChangeData(['current_password' => 'Wrong-pass1']));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password' => 'The password is incorrect.']);

    expect(Hash::check('Secret-pass1', $user->fresh()->password))->toBeTrue();
});

it('returns 422 and keeps the old password when the new password is invalid', function (array $passwordFields, string $message) {
    $user = User::factory()->create(['password' => 'Secret-pass1']);

    $response = $this->actingAs($user)
        ->putJson('/api/v1/profile/password', validPasswordChangeData($passwordFields));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => $message]);

    expect(Hash::check('Secret-pass1', $user->fresh()->password))->toBeTrue();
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
        ['password_confirmation' => 'Different-pass3'],
        'The password field confirmation does not match.',
    ],
]);
