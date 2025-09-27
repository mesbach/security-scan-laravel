<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class HardcodedCredentialsRule implements Rule
{
    public function name(): string
    {
        return "Hardcoded API Keys / Credentials";
    }

    public function description(): string
    {
        return "Detects hardcoded secrets, API keys, or passwords in code.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [app_path(), base_path()];

        foreach ($paths as $path) {
            if (!File::exists($path))
                continue;
            foreach (File::allFiles($path) as $file) {
                $content = File::get($file->getRealPath());
                if (preg_match('/(api_key|secret|password)\s*=\s*[\'"][^\'"]+[\'"]/', $content)) {
                    $issues[] = "Hardcoded credential in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
