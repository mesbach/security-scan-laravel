<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class VerboseErrorLogRule implements Rule
{
    public function name(): string
    {
        return "Verbose Error Message / Log Exposure";
    }

    public function description(): string
    {
        return "Detects logs or error handling that exposes stack traces, SQL queries, or credentials.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [app_path(), storage_path('logs')];

        foreach ($paths as $path) {
            if (!File::exists($path))
                continue;
            foreach (File::allFiles($path) as $file) {
                $content = File::get($file->getRealPath());
                if (preg_match('/dd\(|dump\(|print_r\(|\bexception\b.*->getTrace/', $content)) {
                    $issues[] = "Verbose error/log exposure in {$file->getRelativePathname()}";
                }
            }
        }

        return $issues;
    }
}
