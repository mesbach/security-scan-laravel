<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;

class AbandonedPackageRule implements Rule
{
    public function name(): string
    {
        return "Abandoned / Unmaintained Package";
    }

    public function description(): string
    {
        return "Detects packages that are abandoned or no longer maintained.";
    }

    public function scan(): array
    {
        $issues = [];
        $lockFile = base_path('composer.lock');

        if (!file_exists($lockFile))
            return $issues;

        $composerLock = json_decode(file_get_contents($lockFile), true);
        foreach ($composerLock['packages'] ?? [] as $package) {
            if (!empty($package['abandoned'])) {
                $issues[] = "Package {$package['name']} is abandoned.";
            }
        }

        return $issues;
    }
}
