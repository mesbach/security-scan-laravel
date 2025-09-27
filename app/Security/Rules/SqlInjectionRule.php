<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;
use PhpParser\ParserFactory;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\Node;

class SqlInjectionRule implements Rule
{
    public function name(): string
    {
        return "SQL Injection Vulnerability (Advanced: Classic, Union, Blind, Time-based)";
    }

    public function description(): string
    {
        return "Scans project files for SQL injection vulnerabilities using regex + AST analysis, including common attack patterns.";
    }

    public function scan(): array
    {
        $issues = [];
        $paths = [
            base_path('app'),
            base_path('routes'),
        ];

        // 🔎 Quick regex for raw concatenation
        $patterns = [
            '/DB::select\s*\(\s*".*\.\s*\$[a-zA-Z_]\w*/i' => ['Possible SQL injection in DB::select() with concatenation.', 'High'],
            '/DB::statement\s*\(\s*".*\.\s*\$[a-zA-Z_]\w*/i' => ['Possible SQL injection in DB::statement() with concatenation.', 'High'],
            '/DB::unprepared\s*\(\s*".*\.\s*\$[a-zA-Z_]\w*/i' => ['Possible SQL injection in DB::unprepared().', 'High'],
            '/->whereRaw\s*\(\s*".*\.\s*\$[a-zA-Z_]\w*/i' => ['Possible SQL injection in whereRaw().', 'High'],
            '/DB::raw\s*\(\s*".*\.\s*\$[a-zA-Z_]\w*/i' => ['Unsafe DB::raw() usage with concatenation.', 'High'],
            '/->orderBy\s*\(\s*\$[a-zA-Z_]\w*/i' => ['Dynamic column name in orderBy().', 'Medium'],
            '/->join\s*\(\s*\$[a-zA-Z_]\w*/i' => ['Dynamic table/column name in join().', 'Medium'],
            '/->from\s*\(\s*\$[a-zA-Z_]\w*/i' => ['Dynamic table in from().', 'Medium'],
            '/->select\s*\(\s*\$[a-zA-Z_]\w*/i' => ['Dynamic column name in select().', 'Medium'],
            '/->exec\s*\(\s*\$[a-zA-Z_]\w*/i' => ['Direct PDO exec() may be unsafe.', 'High']
        ];

        // 🔥 SQLi payload patterns (classic, union, blind, time-based)
        $payloadPatterns = [
            '/UNION\s+SELECT/i' => ['Possible UNION-based SQL injection.', 'High'],
            '/SLEEP\s*\(/i' => ['Possible time-based SQL injection (MySQL SLEEP).', 'Critical'],
            '/BENCHMARK\s*\(/i' => ['Possible time-based SQL injection (MySQL BENCHMARK).', 'Critical'],
            '/pg_sleep\s*\(/i' => ['Possible time-based SQL injection (PostgreSQL pg_sleep).', 'Critical'],
            '/AND\s+1\s*=\s*1/i' => ['Possible Boolean-based SQL injection (always true).', 'Medium'],
            '/AND\s+1\s*=\s*2/i' => ['Possible Boolean-based SQL injection (always false).', 'Medium'],
            '/OR\s+1\s*=\s*1/i' => ['Possible Boolean-based SQL injection (always true with OR).', 'Medium'],
        ];

        $parser = (new ParserFactory)->createForNewestSupportedVersion();

        foreach ($paths as $path) {
            $files = File::allFiles($path);

            foreach ($files as $file) {
                $content = File::get($file->getPathname());

                // Step 1: Regex quick scan
                foreach (array_merge($patterns, $payloadPatterns) as $pattern => $meta) {
                    [$message, $severity] = $meta;
                    if (preg_match_all($pattern, $content, $matches)) {
                        foreach ($matches[0] as $line) {
                            $issues[] = [
                                'file' => $file->getRelativePathname(),
                                'issue' => $message,
                                'severity' => $severity,
                                'code' => trim($line),
                                'recommendation' => "Use parameter binding or whitelist validation instead of string concatenation."
                            ];
                        }
                    }
                }

                // Step 2: AST scan
                try {
                    $ast = $parser->parse($content);
                    $traverser = new NodeTraverser();

                    $issuesRef = &$issues;

                    $traverser->addVisitor(new class ($file, $issuesRef) extends NodeVisitorAbstract {
                        private $file;
                        private $issues;

                        public function __construct($file, &$issues)
                        {
                            $this->file = $file;
                            $this->issues = &$issues;
                        }

                        public function enterNode(Node $node)
                        {
                            // --- Detect DB::static calls ---
                            if ($node instanceof Node\Expr\StaticCall) {
                                $class = $node->class instanceof Node\Name ? $node->class->toString() : null;
                                $method = $node->name instanceof Node\Identifier ? $node->name->toString() : null;

                                if ($class === 'DB') {
                                    if (in_array($method, ['select', 'statement', 'unprepared', 'raw', 'table'])) {
                                        $this->checkArg($node, $method, "DB::{$method}()");
                                    }
                                }
                            }

                            // --- Detect method calls ---
                            if ($node instanceof Node\Expr\MethodCall) {
                                $method = $node->name instanceof Node\Identifier ? $node->name->toString() : null;

                                // Raw clauses
                                if (in_array($method, ['whereRaw', 'orWhereRaw', 'havingRaw', 'orderByRaw', 'groupByRaw'])) {
                                    $this->checkArg($node, $method, $method . "()");
                                }

                                // orderBy($column, $direction)
                                if ($method === 'orderBy') {
                                    if (isset($node->args[0]) && $node->args[0]->value instanceof Node\Expr\Variable) {
                                        $this->report("Dynamic column name in orderBy()", $node->args[0]->value, 'Medium');
                                    }
                                    if (isset($node->args[1]) && $node->args[1]->value instanceof Node\Expr\Variable) {
                                        $this->report("Dynamic order direction in orderBy()", $node->args[1]->value, 'Medium');
                                    }
                                }

                                // from($table)
                                if ($method === 'from' && isset($node->args[0]) && $node->args[0]->value instanceof Node\Expr\Variable) {
                                    $this->report("Dynamic table name in from()", $node->args[0]->value, 'Medium');
                                }

                                // select($dynamicColumn)
                                if ($method === 'select' && isset($node->args[0]) && $node->args[0]->value instanceof Node\Expr\Variable) {
                                    $this->report("Dynamic column name in select()", $node->args[0]->value, 'Medium');
                                }
                            }

                            // --- Detect PDO exec/query ---
                            if ($node instanceof Node\Expr\MethodCall) {
                                $method = $node->name instanceof Node\Identifier ? $node->name->toString() : null;
                                if (in_array($method, ['exec', 'query', 'prepare'])) {
                                    $this->checkArg($node, $method, "PDO::{$method}()");
                                }
                            }
                        }

                        private function checkArg(Node $node, string $method, string $label)
                        {
                            if (!isset($node->args[0])) {
                                return;
                            }
                            $arg = $node->args[0]->value;
                            if ($arg instanceof Node\Scalar\Encapsed || $arg instanceof Node\Expr\BinaryOp\Concat) {
                                $this->report("SQL injection risk in {$label} with variable interpolation.", $arg, 'High');
                            }
                            if ($arg instanceof Node\Expr\Variable) {
                                $this->report("Dynamic input in {$label} may be unsafe.", $arg, 'High');
                            }
                            // Detect sprintf/str_replace usage
                            if ($arg instanceof Node\Expr\FuncCall) {
                                if ($arg->name instanceof Node\Name && in_array($arg->name->toString(), ['sprintf', 'str_replace'])) {
                                    $this->report("SQL string built using {$arg->name->toString()} in {$label}.", $arg, 'High');
                                }
                            }
                        }

                        private function report(string $message, Node $node, string $severity)
                        {
                            $this->issues[] = [
                                'file' => $this->file->getRelativePathname(),
                                'issue' => $message,
                                'severity' => $severity,
                                'code' => $this->getCodeSnippet($node),
                                'recommendation' => "Use bindings, query builder methods, or strict whitelist validation."
                            ];
                        }

                        private function getCodeSnippet(Node $node): string
                        {
                            if ($node instanceof Node\Scalar\Encapsed) {
                                return implode('', array_map(function ($part) {
                                    return $part instanceof Node\Scalar\EncapsedStringPart ? $part->value : '${var}';
                                }, $node->parts));
                            }
                            return 'Suspicious expression detected...';
                        }
                    });

                    $traverser->traverse($ast);
                } catch (\Exception $e) {
                    // skip parse error
                }
            }
        }

        return $issues;
    }
}
