<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class ApiWithoutAuthRule implements Rule
{
    public function name(): string
    {
        return "API Route Without Authentication";
    }

    public function description(): string
    {
        return "Detects API routes missing auth:sanctum or auth:api middleware.";
    }

    public function scan(): array
    {
        $issues = [];
        $apiRoutes = base_path('routes/api.php');

        if (!file_exists($apiRoutes))
            return $issues;

        $content = File::get($apiRoutes);
        preg_match_all('/Route::(get|post|put|delete|patch)\([^)]+\)/', $content, $matches);

        foreach ($matches[0] as $route) {
            if (!preg_match('/middleware\([\'"](auth|auth:sanctum|auth:api)[\'"]\)/', $route)) {
                $issues[] = "API route without auth middleware: {$route}";
            }
        }

        return $issues;
    }
}
