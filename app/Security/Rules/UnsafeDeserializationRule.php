<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class UnsafeDeserializationRule implements Rule
{
    public function name(): string
    {
        return "Unsafe Deserialization (JSON/YAML)";
    }

    public function description(): string
    {
        return "Detects deserialization of JSON or YAML input without proper filtering.";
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
                if (preg_match('/json_decode\(\s*\$request->input|Yaml::parse\(\$request->input/', $content)) {
                    $issues[] = "Potential unsafe deserialization in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
