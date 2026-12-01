<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\AnyValidator;
use MMNewmedia\Xsd\WildcardNamespaceType;
use PHPUnit\Framework\TestCase;

final class WildcardValidatorTest extends TestCase
{
    private object $validator;

    #[\Override]
    protected function setUp(): void
    {
        $this->validator = new class {
            use AnyValidator;

            /**
             * @param list<string> $constraints
             */
            public function matches(string $namespace, array $constraints, ?string $targetNamespace): bool
            {
                return $this->wildcardNamespaceMatches($namespace, $constraints, $targetNamespace);
            }
        };
    }

    public function testEmptyConstraintsAllowAnyNamespace(): void
    {
        self::assertTrue($this->namespaceMatches('urn:example:any'));
        self::assertTrue($this->namespaceMatches(''));
    }

    public function testAnyAllowsQualifiedAndUnqualifiedNamespaces(): void
    {
        $constraints = [WildcardNamespaceType::ANY->value];

        self::assertTrue($this->namespaceMatches('urn:example:any', $constraints));
        self::assertTrue($this->namespaceMatches('', $constraints));
        self::assertTrue($this->namespaceMatches('urn:example:invoice', $constraints));
    }

    public function testLocalAllowsOnlyUnqualifiedNamespaces(): void
    {
        $constraints = [WildcardNamespaceType::LOCAL->value];

        self::assertTrue($this->namespaceMatches('', $constraints));
        self::assertFalse($this->namespaceMatches('urn:example:any', $constraints));
    }

    public function testTargetNamespaceAllowsOnlyTheTargetNamespace(): void
    {
        $constraints = [WildcardNamespaceType::TARGET->value];

        self::assertTrue($this->namespaceMatches('urn:example:invoice', $constraints, 'urn:example:invoice'));
        self::assertFalse($this->namespaceMatches('urn:example:other', $constraints, 'urn:example:invoice'));
        self::assertFalse($this->namespaceMatches('', $constraints, 'urn:example:invoice'));
        self::assertFalse($this->namespaceMatches('', $constraints));
    }

    public function testOtherExcludesTargetNamespaceAndUnqualifiedAttributes(): void
    {
        $constraints = [WildcardNamespaceType::OTHER->value];

        self::assertTrue($this->namespaceMatches('urn:example:other', $constraints, 'urn:example:invoice'));
        self::assertFalse($this->namespaceMatches('urn:example:invoice', $constraints, 'urn:example:invoice'));
        self::assertFalse($this->namespaceMatches('', $constraints, 'urn:example:invoice'));
    }

    public function testExplicitNamespaceList(): void
    {
        $constraints = ['urn:example:commonbasic', 'urn:example:commonaggregate'];

        self::assertTrue($this->namespaceMatches('urn:example:commonbasic', $constraints));
        self::assertTrue($this->namespaceMatches('urn:example:commonaggregate', $constraints));
        self::assertFalse($this->namespaceMatches('urn:example:other', $constraints));
        self::assertFalse($this->namespaceMatches('', $constraints));
    }

    private function namespaceMatches(string $namespace, array $constraints = [], ?string $targetNamespace = null): bool
    {
        /** @var object{matches: callable(string, list<string>, ?string): bool} $validator */
        $validator = $this->validator;

        return $validator->matches($namespace, $constraints, $targetNamespace);
    }
}
