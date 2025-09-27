<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class RouteWithoutAuthRule implements Rule
{
    public function name(): string
    {
        return "Route without Authentication";
    }

    public function description(): string
    {
        return "Detects sensitive routes missing auth middleware.";
    }

    public function scan(): array
    {
        $issues = [];
        $routeFiles = [base_path('routes/web.php'), base_path('routes/api.php')];

        foreach ($routeFiles as $file) {
            if (!File::exists($file))
                continue;

            $content = File::get($file);
            preg_match_all('/Route::(get|post|put|delete|patch)\([^)]+\)\s*;/', $content, $matches);

            foreach ($matches[0] as $route) {
                if (!preg_match('/middleware\([\'"][^\'"]*auth[^\'"]*[\'"]\)/', $route)) {
                    $issues[] = "Potentially unprotected route in " . basename($file) . ": $route";
                }
            }
        }

        return $issues;
    }
}
