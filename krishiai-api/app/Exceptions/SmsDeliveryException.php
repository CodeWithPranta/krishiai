<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsDeliveryException extends Exception
{
    /**
     * Render the exception as a JSON response for the SPA.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'We could not send the verification code by SMS. Please try again shortly.',
        ], 503);
    }
}
