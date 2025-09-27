<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class BladeXSSRule implements Rule
{
    public function name(): string
    {
        return "Blade Template XSS";
    }

    public function description(): string
    {
        return "Detects unescaped Blade output ({!! !!}) that could allow XSS attacks.";
    }

    public function scan(): array
    {
        $issues = [];
        $viewPath = resource_path('views');

        if (!File::exists($viewPath))
            return $issues;

        foreach (File::allFiles($viewPath) as $file) {
            $content = File::get($file->getRealPath());
            if (preg_match('/\{!!\s*.+?\s*!!\}/', $content)) {
                $issues[] = "Unescaped output in Blade: " . $file->getRelativePathname();
            }
        }

        return $issues;
    }
}
