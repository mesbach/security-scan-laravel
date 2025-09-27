<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Security\Scanner;

class SecurityScan extends Command
{
    protected $signature = 'security:scan';
    protected $description = 'Scan Laravel project for common security vulnerabilities';

    public function handle()
    {
        $this->info("🔍 Starting Laravel Security Scan...\n");

        $scanner = new Scanner();
        $report = $scanner->run();

        foreach ($report->summary() as $rule => $issues) {
            if (count($issues) > 0) {
                $this->error("⚠️ {$rule}");
                foreach ($issues as $issue) {
                    $this->line("   - {$issue}");
                }
            } else {
                $this->info("✅ {$rule} - clean");
            }
        }

        if (!$report->hasIssues()) {
            $this->info("\n🎉 No vulnerabilities found!");
        }

        return 0;
    }
}
