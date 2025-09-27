<?php

namespace App\Security;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;

class Scanner
{
    /** @var Rule[] */
    protected array $rules = [];

    public function __construct()
    {
        $this->loadRules();
    }

    protected function loadRules(): void
    {
        $namespace = "App\\Security\\Rules";
        $rulesPath = app_path("Security/Rules");

        foreach (File::allFiles($rulesPath) as $file) {
            $class = $namespace . "\\" . $file->getFilenameWithoutExtension();
            if (class_exists($class)) {
                $instance = new $class();
                if ($instance instanceof Rule) {
                    $this->rules[] = $instance;
                }
            }
        }
    }

    public function run(): Report
    {
        $report = new Report();

        foreach ($this->rules as $rule) {
            $issues = $rule->scan();
            $report->addResult($rule->name(), $issues);
        }

        return $report;
    }
}
