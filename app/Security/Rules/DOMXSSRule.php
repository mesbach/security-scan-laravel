<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class DOMXSSRule implements Rule
{
    public function name(): string
    {
        return "DOM XSS Risk";
    }

    public function description(): string
    {
        return "Detects JavaScript usage of window.location or document.write with untrusted input.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [resource_path('js'), public_path('js')];

        foreach ($paths as $path) {
            if (!File::exists($path))
                continue;
            foreach (File::allFiles($path) as $file) {
                $content = File::get($file->getRealPath());
                if (preg_match('/(window\.location|document\.write|innerHTML)\s*=.*(\$|\binput\b)/', $content)) {
                    $issues[] = "Potential DOM XSS in JS file: " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
