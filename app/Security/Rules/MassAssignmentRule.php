<?php

namespace App\Security\Rules;

use App\Security\Contracts\Rule;
use Illuminate\Support\Facades\File;
use PhpParser\ParserFactory;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\Node;

class MassAssignmentRule implements Rule
{
    public function name(): string
    {
        return "Mass Assignment Vulnerability";
    }

    public function description(): string
    {
        return "Detects models without \$fillable or with \$guarded = [] which make them vulnerable to mass assignment.";
    }

    public function scan(): array
    {
        $issues = [];
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        $modelPath = app_path('Models');

        if (!File::exists($modelPath))
            return $issues;

        foreach (File::allFiles($modelPath) as $file) {
            $code = File::get($file->getRealPath());
            try {
                $ast = $parser->parse($code);
            } catch (\Throwable $e) {
                continue;
            }

            $traverser = new NodeTraverser();
            $traverser->addVisitor(new class ($file, $issues) extends NodeVisitorAbstract {
                private $file;
                private $issues;
                public function __construct($file, &$issues)
                {
                    $this->file = $file;
                    $this->issues = &$issues;
                }

                public function enterNode(Node $node)
                {
                    if ($node instanceof Node\Stmt\Class_) {
                        $hasFillable = false;
                        $hasGuarded = false;
                        $guardedEmpty = false;

                        foreach ($node->stmts as $stmt) {
                            if ($stmt instanceof Node\Stmt\Property) {
                                foreach ($stmt->props as $prop) {
                                    if ($prop->name->toString() === 'fillable')
                                        $hasFillable = true;
                                    if ($prop->name->toString() === 'guarded') {
                                        $hasGuarded = true;
                                        if ($prop->default instanceof Node\Expr\Array_ && count($prop->default->items) === 0) {
                                            $guardedEmpty = true;
                                        }
                                    }
                                }
                            }
                        }

                        if (!$hasFillable && !$hasGuarded) {
                            $this->issues[] = "Model {$node->name->toString()} in {$this->file->getFilename()} has no \$fillable or \$guarded property.";
                        }
                        if ($guardedEmpty) {
                            $this->issues[] = "Model {$node->name->toString()} in {$this->file->getFilename()} has \$guarded = [].";
                        }
                    }
                }
            });
            $traverser->traverse($ast);
        }

        return $issues;
    }
}
