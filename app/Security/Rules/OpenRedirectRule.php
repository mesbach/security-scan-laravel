<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class OpenRedirectRule implements Rule
{
    public function name(): string
    {
        return "Open Redirect";
    }

    public function description(): string
    {
        return "Detects usage of redirect() with user-controlled input.";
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
                if (preg_match('/redirect\(\s*\$request->input/', $content)) {
                    $issues[] = "Potential open redirect in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
