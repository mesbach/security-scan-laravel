<?php

namespace App\Security;

class Report
{
    protected array $results = [];

    public function addResult(string $ruleName, array $issues): void
    {
        $this->results[$ruleName] = $issues;
    }

    public function hasIssues(): bool
    {
        foreach ($this->results as $issues) {
            if (count($issues) > 0) {
                return true;
            }
        }
        return false;
    }

    public function summary(): array
    {
        return $this->results;
    }
}
