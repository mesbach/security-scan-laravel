<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class UnsafeFileUploadRule implements Rule
{
    public function name(): string
    {
        return "Unsafe File Upload";
    }

    public function description(): string
    {
        return "Detects file upload without MIME/type/extension validation.";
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
                if (preg_match('/->file\(.*\)|request\(\)->file\(/', $content) && !preg_match('/mimes|extension|validate/', $content)) {
                    $issues[] = "File upload without validation in " . $file->getRelativePathname();
                }
            }
        }

        return $issues;
    }
}
