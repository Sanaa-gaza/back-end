<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * The tender is not in a status that allows this action (e.g. pausing a
 * cancelled tender). Rendered as 409 with the standard error envelope.
 */
class InvalidTenderTransition extends RuntimeException
{
    use ApiResponse;

    public function render(): JsonResponse
    {
        return $this->error($this->getMessage(), [], 409);
    }
}
