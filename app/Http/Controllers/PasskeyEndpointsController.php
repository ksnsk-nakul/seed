<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

final class PasskeyEndpointsController extends Controller
{
    /**
     * Expose the WebAuthn endpoints so the browser knows where to enrol and manage passkeys.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'enroll' => route('security.edit'),
            'manage' => route('security.edit'),
        ]);
    }
}
