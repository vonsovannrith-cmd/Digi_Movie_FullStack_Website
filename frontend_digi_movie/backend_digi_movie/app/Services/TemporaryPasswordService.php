<?php

namespace App\Services;

use Illuminate\Support\Str;

class TemporaryPasswordService
{
    /**
     * Generate a temporary password.
     */
    public function generate(): string
    {
        return Str::random(16);
    }
}
