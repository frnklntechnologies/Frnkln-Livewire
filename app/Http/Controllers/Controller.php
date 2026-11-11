<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Mask a secret value for safe display in the frontend.
     * Shows only the last 4 characters, replacing the rest with bullets.
     */
    protected function maskSecret(?string $value, int $visibleChars = 4): ?string
    {
        if (empty($value)) {
            return null;
        }

        $length = strlen($value);

        if ($length <= $visibleChars) {
            return str_repeat('•', $length);
        }

        return str_repeat('•', $length - $visibleChars).substr($value, -$visibleChars);
    }
}
