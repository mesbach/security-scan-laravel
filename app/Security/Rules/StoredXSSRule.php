<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class StoredXSSRule implements Rule
{
    public function name(): string
    {
        return "Stored XSS";
    }

    public function description(): string
    {
        return "Detects user input being saved to DB and outputted without escaping.";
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
                if (preg_match('/Model::create\(|->update\(/', $content) && preg_match('/{!!/', $content)) {
                    $issues[] = "Potential stored XSS in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
