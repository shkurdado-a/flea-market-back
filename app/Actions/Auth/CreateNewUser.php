<?php

namespace App\Actions\Auth;

use App\Models\User;

class CreateNewUser
{
    /**
     * Create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function handle(array $input): User
    {
        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }
}
