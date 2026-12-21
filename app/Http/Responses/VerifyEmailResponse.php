<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    public function toResponse($request): \Symfony\Component\HttpFoundation\Response|JsonResponse
    {
        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->route('profile.edit');
    }
}
