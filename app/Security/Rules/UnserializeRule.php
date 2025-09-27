<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class UnserializeRule implements Rule
{
    public function name(): string
    {
        return "Insecure Deserialization (unserialize)";
    }

    public function description(): string
    {
        return "Detects usage of unserialize() on user input which can lead to code execution.";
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
                if (preg_match('/unserialize\s*\(\s*\$request->input/', $content)) {
                    $issues[] = "Potential insecure deserialization in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
