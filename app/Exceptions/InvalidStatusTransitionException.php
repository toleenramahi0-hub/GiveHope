<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when an action is not allowed from the record's current status,
 * e.g. approving a request that is not pending. Rendered as 422.
 */
class InvalidStatusTransitionException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $currentStatus = null)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'current_status' => $this->currentStatus,
        ], 422);
    }
}
