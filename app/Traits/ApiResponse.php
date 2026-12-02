<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    protected function success(mixed $data = [], string $message = '', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], $status);
    }

    /**
     * $code is an optional machine-readable reason (e.g. "subscription_required")
     * for errors the frontend must tell apart. Omitted from the body when null.
     */
    protected function error(string $message, array $errors = [], int $status = 422, ?string $code = null): JsonResponse
    {
        $body = [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ];

        if ($code !== null) {
            $body['code'] = $code;
        }

        return response()->json($body, $status);
    }
}
