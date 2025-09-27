<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class ReflectedXSSRule implements Rule
{
    public function name(): string
    {
        return "Reflected XSS";
    }

    public function description(): string
    {
        return "Detects usage of user input directly in response() which may cause reflected XSS.";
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
                if (preg_match('/response\(\s*\$request->input\(/', $content)) {
                    $issues[] = "Potential reflected XSS in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
