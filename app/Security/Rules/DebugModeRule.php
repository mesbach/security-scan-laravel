<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class DebugModeRule implements Rule
{
    public function name(): string
    {
        return "Debug Mode Enabled";
    }

    public function description(): string
    {
        return "Checks if APP_DEBUG=true in .env (should be false in production).";
    }

    public function scan(): array
    {
        $issues = [];
        $envPath = base_path('.env');

        if (File::exists($envPath)) {
            $envContent = File::get($envPath);
            if (preg_match('/APP_DEBUG\s*=\s*true/i', $envContent)) {
                $issues[] = ".env has APP_DEBUG enabled.";
            }
        }

        return $issues;
    }
}
