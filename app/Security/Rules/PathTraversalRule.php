<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class PathTraversalRule implements Rule
{
    public function name(): string
    {
        return "Path Traversal Risk";
    }

    public function description(): string
    {
        return "Detects Storage::get() or include() using user-supplied paths.";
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
                if (preg_match('/Storage::get\(\s*\$request->input|\binclude\(\$request->/', $content)) {
                    $issues[] = "Potential path traversal in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
