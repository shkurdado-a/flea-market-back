<?php

namespace App\Http\Responses;

use App\Http\Resources\Auth\UserResource;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /**
     * Return the authenticated user, the same payload as the "me" endpoint.
     */
    public function toResponse($request): JsonResponse
    {
        return (new UserResource($request->user()))->response();
    }
}
