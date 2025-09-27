<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class SSRFRule implements Rule
{
    public function name(): string
    {
        return "Server-Side Request Forgery (SSRF)";
    }

    public function description(): string
    {
        return "Detects HTTP requests using user-supplied URLs without validation.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [app_path()];

        foreach ($paths as $path) {
            if (!File::exists($path))
                continue;
            foreach (File::allFiles($path) as $file) {
                $content = File::get($file->getRealPath());
                if (preg_match('/Http::(get|post|put|delete)\(\s*\$request->input/', $content)) {
                    $issues[] = "Potential SSRF in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
