<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class SessionFixationRule implements Rule
{
    public function name(): string
    {
        return "Session Fixation Risk";
    }

    public function description(): string
    {
        return "Checks if session()->regenerate() is missing after login, which may lead to session fixation attacks.";
    }

    public function scan(): array
    {
        $issues = [];
        $authPath = app_path('Http/Controllers/Auth');

        if (!File::exists($authPath))
            return $issues;

        foreach (File::allFiles($authPath) as $file) {
            $content = File::get($file->getRealPath());
            if (preg_match('/function\s+login\s*\(.*\)\s*{.*}/s', $content, $matches)) {
                if (!preg_match('/session\(\)->regenerate\(\)/', $matches[0])) {
                    $issues[] = "Session regeneration missing in login function: {$file->getRelativePathname()}";
                }
            }
        }

        return $issues;
    }
}
