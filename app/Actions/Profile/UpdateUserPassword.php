<?php

namespace App\Actions\Profile;

use App\Models\User;

class UpdateUserPassword
{
    /**
     * Replace the user's password; the model cast hashes it.
     */
    public function handle(User $user, string $password): void
    {
        $user->update(['password' => $password]);
    }
}
