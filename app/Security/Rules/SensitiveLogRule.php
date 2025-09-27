<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class SensitiveLogRule implements Rule
{
    public function name(): string
    {
        return "Sensitive Data in Logs";
    }

    public function description(): string
    {
        return "Detects logging of passwords, tokens, or user input directly.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [app_path(), storage_path('logs')];

        foreach ($paths as $path) {
            if (!File::exists($path))
                continue;
            foreach (File::allFiles($path) as $file) {
                $content = File::get($file->getRealPath());
                if (preg_match('/Log::(info|debug|error)\(.*(password|token|secret|passwd).*\)/i', $content)) {
                    $issues[] = "Sensitive data logged in {$file->getRelativePathname()}";
                }
            }
        }

        return $issues;
    }
}
