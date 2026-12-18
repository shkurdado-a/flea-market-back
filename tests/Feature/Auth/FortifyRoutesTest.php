<?php

use App\Models\User;

it('returns 404 for the Fortify routes replaced by application endpoints', function (string $method, string $uri) {
    $user = User::factory()->create();

    $this->actingAs($user)->json($method, $uri)->assertNotFound();
})->with([
    'profile information' => ['PUT', '/api/v1/user/profile-information'],
    'password' => ['PUT', '/api/v1/user/password'],
]);
