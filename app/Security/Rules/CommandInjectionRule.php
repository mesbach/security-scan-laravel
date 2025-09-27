<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class CommandInjectionRule implements Rule
{
    public function name(): string
    {
        return "Command Injection";
    }

    public function description(): string
    {
        return "Detects usage of exec(), system(), shell_exec() with user input.";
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
                if (preg_match('/(exec|system|shell_exec)\s*\(.*\$request->input/', $content)) {
                    $issues[] = "Potential command injection in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
