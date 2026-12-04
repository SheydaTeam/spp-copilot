<?php

declare(strict_types=1);

namespace Spp\Tests;

use PHPUnit\Framework\TestCase;
use Spp\Compiler\CompilationException;
use Spp\Compiler\Compiler;
use Spp\Compiler\FeatureRegistry;

final class CompilerTest extends TestCase
{
    public function testCompilesNamespaceClassAndFunction(): void
    {
        $source = <<<'PHP'
<?php
namespace Example;

use Example\Value;

function add(int $left, int $right): int {
    return $left + $right;
}

class Greeter {
    public string $name = 'SPP';

    public function greet(string $suffix = '!'): string {
        if ($this->name !== '') {
            return $this->name . $suffix;
        }
        return '';
    }
}
PHP;

        $program = (new Compiler())->compileSource('/fixture.php', $source);
        $module = $program->modules[0];
        self::assertSame('Example', $module->namespace);
        self::assertCount(1, $module->imports);
        self::assertCount(2, $module->declarations);
        self::assertSame(
            json_encode($program->toArray(), JSON_UNESCAPED_SLASHES),
            json_encode($program->toArray(), JSON_UNESCAPED_SLASHES),
        );
    }

    public function testRejectsTraitWithActionableDiagnostic(): void
    {
        $this->expectException(CompilationException::class);
        try {
            (new Compiler())->compileSource('/fixture.php', '<?php trait Helper { public function help() {} }');
        } catch (CompilationException $exception) {
            self::assertSame('php.trait', $exception->diagnostics[0]->featureId);
            self::assertStringContainsString('/fixture.php', $exception->diagnostics[0]->file);
            throw $exception;
        }
    }

    public function testRejectsEval(): void
    {
        $this->expectException(CompilationException::class);
        (new Compiler())->compileSource('/fixture.php', '<?php eval("return 1;");');
    }

    public function testRejectsNamedConstantFetchDuringCompatibilityAnalysis(): void
    {
        try {
            (new Compiler())->compileSource('/fixture.php', '<?php function value() { return APP_VERSION; }');
            self::fail('Named constant fetch should be rejected.');
        } catch (CompilationException $exception) {
            self::assertSame('php.constant', $exception->diagnostics[0]->featureId);
        }
    }

    public function testReportsLoopsAsUnsupportedControlFlow(): void
    {
        try {
            (new Compiler())->compileSource('/fixture.php', '<?php function loop() { while (true) {} }');
            self::fail('Loop control flow should be rejected.');
        } catch (CompilationException $exception) {
            self::assertSame('php.control-flow', $exception->diagnostics[0]->featureId);
        }
    }

    public function testRejectsDynamicFunctionCall(): void
    {
        $this->expectException(CompilationException::class);
        (new Compiler())->compileSource('/fixture.php', '<?php $name = "strlen"; $name("x");');
    }

    public function testRejectsUnsupportedTopLevelStatementInsteadOfDroppingIt(): void
    {
        $this->expectException(CompilationException::class);
        (new Compiler())->compileSource('/fixture.php', '<?php echo "must not be dropped";');
    }

    public function testRejectsTopLevelExecutableExpressionUntilModuleInitializersAreDefined(): void
    {
        $this->expectException(CompilationException::class);
        (new Compiler())->compileSource('/fixture.php', '<?php function greet() { return 1; } greet();');
    }

    public function testPreservesMultipleNamespaceBlocksAsDistinctModules(): void
    {
        $program = (new Compiler())->compileSource('/fixture.php', <<<'PHP'
<?php
namespace First {
    function first(): int { return 1; }
}
namespace Second {
    function second(): int { return 2; }
}
PHP);

        self::assertCount(2, $program->modules);
        self::assertSame('First', $program->modules[0]->namespace);
        self::assertSame('Second', $program->modules[1]->namespace);
    }

    public function testRejectsNamedOrUnpackedArgumentsBeforeIrLosesTheirSemantics(): void
    {
        $this->expectException(CompilationException::class);
        (new Compiler())->compileSource('/fixture.php', <<<'PHP'
<?php
function target($value) { return $value; }
function caller() { return target(value: 1); }
PHP);
    }

    public function testRejectsIntersectionTypesInsteadOfDroppingThem(): void
    {
$this->expectException(CompilationException::class);
(new Compiler())->compileSource('/fixture.php', '<?php function accepts(Countable&Iterator $value): void {}');
    }

    public function testRejectsArrayUnpackingInsteadOfDroppingItFromIr(): void
    {
$this->expectException(CompilationException::class);
(new Compiler())->compileSource('/fixture.php', '<?php function merge($values) { return [...$values]; }');
    }

    public function testRejectsInvalidStrictTypesValue(): void
    {
$this->expectException(CompilationException::class);
(new Compiler())->compileSource('/fixture.php', '<?php declare(strict_types=2); function value() { return 1; }');
    }

    public function testReportsMultipleUnsupportedNodes(): void
    {
        try {
            (new Compiler())->compileSource('/fixture.php', <<<'PHP'
<?php
eval('1');
$a = function () {};
yield 1;
PHP);
            self::fail('Compilation should fail.');
        } catch (CompilationException $exception) {
            self::assertGreaterThanOrEqual(3, count($exception->diagnostics));
        }
    }

    public function testFeatureRegistryHasConservativeEntries(): void
    {
        $registry = new FeatureRegistry();
        self::assertSame('UNSUPPORTED', $registry->get('php.trait')?->status);
        self::assertSame('UNSUPPORTED', $registry->get('php.eval')?->status);
        self::assertSame('LIMITED', $registry->get('php.class')?->status);
    }

    public function testSyntaxErrorIsStructured(): void
    {
        try {
            (new Compiler())->compileSource('/broken.php', '<?php function broken( {');
            self::fail('Compilation should fail.');
        } catch (CompilationException $exception) {
            self::assertSame('SPP-PARSE-001', $exception->diagnostics[0]->code);
            self::assertSame('/broken.php', $exception->diagnostics[0]->file);
        }
    }

    public function testParsesWeakTypingModeByDefault(): void
    {
        $program = (new Compiler())->compileSource('/weak.php', <<<'PHP'
<?php
function weakIdentity(int $value): int {
    return $value;
}
PHP);

        self::assertSame('weak', $program->modules[0]->typingMode);
    }

    public function testParsesStrictTypingModeDeclaration(): void
    {
        $program = (new Compiler())->compileSource('/strict.php', <<<'PHP'
<?php
declare(strict_types=1);
function strictIdentity(int $value): int {
    return $value;
}
PHP);

        self::assertSame('strict', $program->modules[0]->typingMode);
    }

    public function testWeakAndStrictNativeCallDifferentialFixtures(): void
    {
        require_once __DIR__ . '/fixtures/weak-caller.php';
        require_once __DIR__ . '/fixtures/strict-caller.php';

        self::assertSame(42, weak_to_weak(42.9));
        self::assertSame(42, weak_to_strict(42.9));
        self::assertSame(42, strict_to_weak(42));
        self::assertSame(42, strict_to_strict(42));

        try {
            strict_to_weak(42.9);
            self::fail('Strict caller to weak callee should reject a fractional float.');
        } catch (\TypeError) {
            self::assertTrue(true);
        }

        try {
            strict_to_strict(42.9);
            self::fail('Strict caller to strict callee should reject a fractional float.');
        } catch (\TypeError) {
            self::assertTrue(true);
        }
    }
}
