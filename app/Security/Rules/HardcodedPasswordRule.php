<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class HardcodedPasswordRule implements Rule
{
    public function name(): string
    {
        return "Hardcoded Password Detected";
    }

    public function description(): string
    {
        return "Detects hardcoded passwords in source code which may lead to security breaches.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [app_path(), base_path('routes')];

        foreach ($paths as $path) {
            if (!File::exists($path))
                continue;

            foreach (File::allFiles($path) as $file) {
                $content = File::get($file->getRealPath());
                if (preg_match('/(password|passwd|pwd)\s*=\s*[\'"][^\'"]+[\'"]/', $content)) {
                    $issues[] = "Hardcoded password in {$file->getRelativePathname()}";
                }
            }
        }

        return $issues;
    }
}
