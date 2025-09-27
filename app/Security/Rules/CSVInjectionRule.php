<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class CSVInjectionRule implements Rule
{
    public function name(): string
    {
        return "CSV / Formula Injection";
    }

    public function description(): string
    {
        return "Detects export to CSV without sanitizing values starting with =, +, -, @";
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
                if (preg_match('/->download\(.*\.csv.*\)/', $content) && !preg_match('/preg_replace|sanitize/', $content)) {
                    $issues[] = "Potential CSV injection in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
