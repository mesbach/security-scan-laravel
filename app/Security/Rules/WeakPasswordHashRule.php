<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class WeakPasswordHashRule implements Rule
{
    public function name(): string
    {
        return "Weak Password Hashing";
    }

    public function description(): string
    {
        return "Detects md5, sha1, or plaintext password usage in authentication code.";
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
                if (preg_match('/md5\s*\(/i', $content))
                    $issues[] = "Weak hash (md5) in {$file->getRelativePathname()}";
                if (preg_match('/sha1\s*\(/i', $content))
                    $issues[] = "Weak hash (sha1) in {$file->getRelativePathname()}";
                if (preg_match('/password\s*=\s*[\'"][^\'"]+[\'"]/', $content))
                    $issues[] = "Hardcoded plaintext password in {$file->getRelativePathname()}";
            }
        }

        return $issues;
    }
}
