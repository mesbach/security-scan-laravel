<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\Http;
class LaravelVersionRule implements Rule
{
    public function name(): string
    {
        return "Outdated Laravel Version";
    }

    public function description(): string
    {
        return "Checks if the Laravel version in composer.lock is outdated and has known CVEs.";
    }

    public function scan(): array
    {
        $issues = [];
        $lockFile = base_path('composer.lock');

        if (!file_exists($lockFile)) {
            return $issues;
        }

        $composerLock = json_decode(file_get_contents($lockFile), true);
        foreach ($composerLock['packages'] ?? [] as $package) {
            if ($package['name'] === 'laravel/framework') {
                $version = $package['version'];
                $cveData = $this->fetchCveData($version);
                if ($cveData) {
                    $issues[] = [
                        'package' => 'laravel/framework',
                        'version' => $version,
                        'cve' => $cveData
                    ];
                }
            }
        }

        return $issues;
    }

    private function fetchCveData(string $version): ?array
    {
        $response = Http::get('https://www.opencve.io/api/cve', [
            'vendor' => 'laravel',
            'product' => 'framework',
            'version' => $version,
        ]);

        if ($response->successful()) {
            return $response->json();
        }

        return null;
    }
}
