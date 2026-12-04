<?php

declare(strict_types=1);

namespace Spp\Compiler;

use PhpParser\Node;
use Spp\Compiler\Ir\ArrayLiteral;
use Spp\Compiler\Ir\Assignment;
use Spp\Compiler\Ir\BinaryOperation;
use Spp\Compiler\Ir\Call;
use Spp\Compiler\Ir\ClassDeclaration;
use Spp\Compiler\Ir\FunctionDeclaration;
use Spp\Compiler\Ir\IfStatement;
use Spp\Compiler\Ir\ImportDeclaration;
use Spp\Compiler\Ir\IrNode;
use Spp\Compiler\Ir\Literal;
use Spp\Compiler\Ir\MethodDeclaration;
use Spp\Compiler\Ir\Module;
use Spp\Compiler\Ir\Parameter;
use Spp\Compiler\Ir\Program;
use Spp\Compiler\Ir\PropertyDeclaration;
use Spp\Compiler\Ir\PropertyFetch;
use Spp\Compiler\Ir\ReturnStatement;
use Spp\Compiler\Ir\ThrowStatement;
use Spp\Compiler\Ir\TypeDescriptor;
use Spp\Compiler\Ir\UnaryOperation;
use Spp\Compiler\Ir\Variable;

final class AstToIrTransformer
{
    /** @param list<Node> $ast */
    public function transform(string $file, array $ast): Program
    {
        $modules = [];
        $namespace = null;
        $imports = [];
        $declarations = [];
        $typingMode = 'weak';

        foreach ($ast as $node) {
            if ($node instanceof Node\Stmt\Declare_) {
                foreach ($node->declares as $declare) {
                    if ($declare->key->toString() === 'strict_types'
                        && $declare->value instanceof Node\Scalar\LNumber
                        && $declare->value->value === 1) {
                        $typingMode = 'strict';
                    }
                }
                continue;
            }
            if ($node instanceof Node\Stmt\Namespace_) {
                $namespace = $node->name?->toString();
                foreach ($node->stmts as $statement) {
                    if ($statement instanceof Node\Stmt\Use_) {
                        foreach ($statement->uses as $use) {
                            $imports[] = new ImportDeclaration(
                                SourceRange::fromNode($file, $use),
                                $use->type === Node\Stmt\Use_::TYPE_FUNCTION ? 'function' : ($use->type === Node\Stmt\Use_::TYPE_CONSTANT ? 'constant' : 'class'),
                                $use->name->toString(),
                                $use->alias?->name,
                            );
                        }
                    } elseif ($statement instanceof Node\Stmt\GroupUse) {
                        foreach ($statement->uses as $use) {
                            $imports[] = new ImportDeclaration(SourceRange::fromNode($file, $use), 'class', $statement->prefix->toString() . '\\' . $use->name->toString(), $use->alias?->name);
                        }
                    } else {
                        $declaration = $this->transformDeclaration($file, $statement);
                        if ($declaration !== null) {
                            $declarations[] = $declaration;
                        }
                    }
                }
            } elseif ($node instanceof Node\Stmt\Use_) {
                foreach ($node->uses as $use) {
                    $imports[] = new ImportDeclaration(SourceRange::fromNode($file, $use), 'class', $use->name->toString(), $use->alias?->name);
                }
            } else {
                $declaration = $this->transformDeclaration($file, $node);
                if ($declaration !== null) {
                    $declarations[] = $declaration;
                }
            }
        }

        $range = count($ast) > 0
            ? SourceRange::fromNode($file, $ast[0])
            : new SourceRange(new SourceLocation($file, 1, 1), new SourceLocation($file, 1, 1));
        $modules[] = new Module($range, $namespace, $imports, $declarations, $typingMode);

        return new Program($range, $modules);
    }

    private function transformDeclaration(string $file, Node $node): ?IrNode
    {
        if ($node instanceof Node\Stmt\Function_) {
            $body = [];
            foreach ($node->stmts as $statement) {
                $ir = $this->transformStatement($file, $statement);
                if ($ir !== null) $body[] = $ir;
            }
            return new FunctionDeclaration(
                SourceRange::fromNode($file, $node),
                $node->name->toString(),
                $this->transformParameters($file, $node->params),
                $this->transformType($file, $node->getReturnType()),
                $body,
            );
        }

        if ($node instanceof Node\Stmt\Class_) {
            $members = [];
            foreach ($node->stmts as $member) {
                if ($member instanceof Node\Stmt\ClassMethod) {
                    $body = [];
                    foreach ($member->stmts ?? [] as $statement) {
                        $ir = $this->transformStatement($file, $statement);
                        if ($ir !== null) $body[] = $ir;
                    }
                    $members[] = new MethodDeclaration(
                        SourceRange::fromNode($file, $member),
                        $member->name->toString(),
                        $this->transformParameters($file, $member->params),
                        $this->transformType($file, $member->getReturnType()),
                        $body,
                        $member->isPublic() ? 'public' : ($member->isProtected() ? 'protected' : 'private'),
                        $member->isStatic(),
                        $member->isAbstract(),
                        $member->isFinal(),
                    );
                } elseif ($member instanceof Node\Stmt\Property) {
                    foreach ($member->props as $property) {
                        $members[] = new PropertyDeclaration(
                            SourceRange::fromNode($file, $property),
                            $property->name->toString(),
                            $this->transformType($file, $member->type),
                            $property->default ? $this->transformExpression($file, $property->default) : null,
                            $member->isPublic() ? 'public' : ($member->isProtected() ? 'protected' : 'private'),
                            $member->isStatic(),
                            $member->isReadonly(),
                        );
                    }
                }
            }
            return new ClassDeclaration(
                SourceRange::fromNode($file, $node),
                $node->name?->toString() ?? '',
                $node->extends?->toString(),
                array_map(static fn (Node\Name $name): string => $name->toString(), $node->implements),
                $members,
                $node->isAbstract(),
                $node->isFinal(),
            );
        }

        return null;
    }

    /** @param list<Node\Param> $params @return list<Parameter> */
    private function transformParameters(string $file, array $params): array
    {
        $parameters = [];
        foreach ($params as $param) {
            $parameters[] = new Parameter(
                SourceRange::fromNode($file, $param),
                $param->var instanceof Node\Expr\Variable && is_string($param->var->name) ? $param->var->name : '',
                $this->transformType($file, $param->type),
                $param->default ? $this->transformExpression($file, $param->default) : null,
                $param->byRef,
                $param->variadic,
            );
        }
        return $parameters;
    }

    private function transformType(string $file, mixed $type): ?TypeDescriptor
    {
        if ($type instanceof Node\NullableType) {
            $inner = $type->type instanceof Node\Identifier
                ? $type->type->toString()
                : ($type->type instanceof Node\Name ? $type->type->toString() : 'mixed');
            return new TypeDescriptor(SourceRange::fromNode($file, $type), [$inner], true);
        }
        if ($type instanceof Node\UnionType) {
            $names = [];
            foreach ($type->types as $part) {
                $names[] = $part instanceof Node\Identifier ? $part->toString() : ($part instanceof Node\Name ? $part->toString() : 'mixed');
            }
            return new TypeDescriptor(SourceRange::fromNode($file, $type), $names, false);
        }
        if ($type instanceof Node\Identifier || $type instanceof Node\Name) {
            return new TypeDescriptor(SourceRange::fromNode($file, $type), [$type->toString()], false);
        }
        return null;
    }

    private function transformStatement(string $file, Node $node): ?IrNode
    {
        if ($node instanceof Node\Stmt\Return_) {
            return new ReturnStatement(SourceRange::fromNode($file, $node), $node->expr ? $this->transformExpression($file, $node->expr) : null);
        }
        if ($node instanceof Node\Stmt\Throw_) {
            return new ThrowStatement(SourceRange::fromNode($file, $node), $this->transformExpression($file, $node->expr));
        }
        if ($node instanceof Node\Stmt\Expression) {
            return $this->transformExpression($file, $node->expr);
        }
        if ($node instanceof Node\Stmt\If_) {
            $body = [];
            foreach ($node->stmts as $statement) {
                $ir = $this->transformStatement($file, $statement);
                if ($ir !== null) $body[] = $ir;
            }
            $elseBody = [];
            if ($node->else !== null) {
                foreach ($node->else->stmts as $statement) {
                    $ir = $this->transformStatement($file, $statement);
                    if ($ir !== null) $elseBody[] = $ir;
                }
            }
            return new IfStatement(SourceRange::fromNode($file, $node), $this->transformExpression($file, $node->cond), $body, $elseBody);
        }
        return null;
    }

    private function transformExpression(string $file, Node\Expr $expr): IrNode
    {
        if ($expr instanceof Node\Scalar) {
            $value = $expr instanceof Node\Scalar\String_ ? $expr->value
                : ($expr instanceof Node\Scalar\Int_ ? $expr->value
                    : ($expr instanceof Node\Scalar\Float_ ? $expr->value
                        : ($expr instanceof Node\Scalar\LNumber ? $expr->value : null)));
            return new Literal(SourceRange::fromNode($file, $expr), $value);
        }
        if ($expr instanceof Node\Expr\Variable && is_string($expr->name)) {
            return new Variable(SourceRange::fromNode($file, $expr), $expr->name);
        }
        if ($expr instanceof Node\Expr\Array_) {
            $items = [];
            foreach ($expr->items as $item) {
                if ($item !== null) {
                    $items[] = [
                        'key' => $item->key ? $this->transformExpression($file, $item->key) : null,
                        'value' => $this->transformExpression($file, $item->value),
                    ];
                }
            }
            return new ArrayLiteral(SourceRange::fromNode($file, $expr), $items);
        }
        if ($expr instanceof Node\Expr\Assign) {
            return new Assignment(
                SourceRange::fromNode($file, $expr),
                $this->transformExpression($file, $expr->var),
                $this->transformExpression($file, $expr->expr),
            );
        }
        if ($expr instanceof Node\Expr\BinaryOp) {
            $operator = $expr->getOperatorSigil();
            return new BinaryOperation(SourceRange::fromNode($file, $expr), $operator, $this->transformExpression($file, $expr->left), $this->transformExpression($file, $expr->right));
        }
        if ($expr instanceof Node\Expr\UnaryMinus || $expr instanceof Node\Expr\UnaryPlus || $expr instanceof Node\Expr\BooleanNot) {
            $operator = $expr instanceof Node\Expr\UnaryMinus ? '-' : ($expr instanceof Node\Expr\UnaryPlus ? '+' : '!');
            return new UnaryOperation(SourceRange::fromNode($file, $expr), $operator, $this->transformExpression($file, $expr->expr));
        }
        if ($expr instanceof Node\Expr\FuncCall) {
            $name = $expr->name instanceof Node\Name ? $expr->name->toString() : '';
            $arguments = array_map(fn (Node\Arg $arg): IrNode => $this->transformExpression($file, $arg->value), $expr->args);
            return new Call(SourceRange::fromNode($file, $expr), 'function', $name, $arguments);
        }
        if ($expr instanceof Node\Expr\ConstFetch) {
            return new Literal(SourceRange::fromNode($file, $expr), ['constant' => $expr->name->toString()]);
        }
        if ($expr instanceof Node\Expr\PropertyFetch && $expr->name instanceof Node\Identifier) {
            return new PropertyFetch(
                SourceRange::fromNode($file, $expr),
                $this->transformExpression($file, $expr->var),
                $expr->name->toString(),
            );
        }
        if ($expr instanceof Node\Expr\MethodCall && $expr->name instanceof Node\Identifier) {
            $arguments = array_map(fn (Node\Arg $arg): IrNode => $this->transformExpression($file, $arg->value), $expr->args);
            return new Call(
                SourceRange::fromNode($file, $expr),
                'method',
                $expr->name->toString(),
                $arguments,
                $this->transformExpression($file, $expr->var),
            );
        }

        throw new CompilationException([
            new Diagnostic(
                'SPP-IR-001',
                'ERROR',
                'Unsupported expression node: ' . $expr::class,
                $file,
                SourceRange::fromNode($file, $expr),
                'php.ir',
                'The expression is outside the current transformer contract.',
                'Rewrite it using a supported expression form.',
            ),
        ]);
    }
}
