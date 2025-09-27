<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class MissingCSRFRule implements Rule
{
    public function name(): string
    {
        return "Missing CSRF Protection";
    }

    public function description(): string
    {
        return "Detects POST forms missing @csrf or routes missing CSRF middleware.";
    }

    public function scan(): array
    {
        $issues = [];
        $viewPath = resource_path('views');
        $routeFiles = [base_path('routes/web.php')];

        foreach ($viewPath ? File::allFiles($viewPath) : [] as $file) {
            $content = File::get($file->getRealPath());
            if (preg_match('/<form[^>]*method=["\']post["\'][^>]*>/', $content) && !preg_match('/@csrf/', $content)) {
                $issues[] = "Form POST without @csrf in " . $file->getRelativePathname();
            }
        }

        foreach ($routeFiles as $routeFile) {
            if (!File::exists($routeFile))
                continue;
            $content = File::get($routeFile);
            if (preg_match('/Route::post\([^)]+\)/', $content) && !preg_match('/middleware\([\'"]csrf[\'"]\)/', $content)) {
                $issues[] = "POST route without CSRF middleware in " . basename($routeFile);
            }
        }

        return $issues;
    }
}
