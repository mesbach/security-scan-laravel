<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class BroadcastAuthRule implements Rule
{
    public function name(): string
    {
        return "Broadcast Channel Without Auth";
    }

    public function description(): string
    {
        return "Detects broadcasting channels without proper authentication checks.";
    }

    public function scan(): array
    {
        $issues = [];
        $channelsFile = base_path('routes/channels.php');

        if (!file_exists($channelsFile))
            return $issues;

        $content = File::get($channelsFile);
        if (preg_match_all('/Broadcast::channel\([^)]+/', $content, $matches)) {
            foreach ($matches[0] as $channel) {
                if (!preg_match('/auth/', $channel)) {
                    $issues[] = "Broadcast channel without auth check: {$channel}";
                }
            }
        }

        return $issues;
    }
}
