<?php

namespace App\Actions\Profile;

use App\Models\User;

class UpdateUserProfile
{
    /**
     * Update the user's name and login email.
     *
     * @param  array{name: string, email: string}  $input
     */
    public function handle(User $user, array $input): User
    {
        $user->update([
            'name' => $input['name'],
            'email' => $input['email'],
        ]);

        return $user;
    }
}
