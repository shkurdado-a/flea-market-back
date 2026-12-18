<?php

namespace App\Http\Controllers\Profile;

use App\Actions\Profile\UpdateUserProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\Auth\UserResource;

class UpdateProfileController extends Controller
{
    public function __invoke(UpdateProfileRequest $request, UpdateUserProfile $updateUserProfile): UserResource
    {
        $user = $updateUserProfile->handle($request->user(), $request->validated());

        return new UserResource($user);
    }
}
