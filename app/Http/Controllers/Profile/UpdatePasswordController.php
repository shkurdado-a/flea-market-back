<?php

namespace App\Http\Controllers\Profile;

use App\Actions\Profile\UpdateUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use Illuminate\Http\Response;

class UpdatePasswordController extends Controller
{
    public function __invoke(UpdatePasswordRequest $request, UpdateUserPassword $updateUserPassword): Response
    {
        $updateUserPassword->handle($request->user(), $request->validated('password'));

        return response()->noContent();
    }
}
