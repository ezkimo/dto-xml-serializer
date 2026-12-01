<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Xsd\Any;
use MMNewmedia\Xsd\ProcessContentsType;
use MMNewmedia\Xsd\WildcardNamespaceType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;

final class AnyTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $any = new Any(
            id: 'any-id',
            namespace: [Namespaces::CBC, 'urn:example:other'],
            processContents: ProcessContentsType::LAX,
            maxOccurs: 5,
            minOccurs: 0,
        );

        self::assertSame('any-id', $any->id);
        self::assertSame([Namespaces::CBC->value, 'urn:example:other'], $any->namespace);
        self::assertSame(ProcessContentsType::LAX, $any->processContents);
        self::assertSame(5, $any->maxOccurs);
        self::assertSame(0, $any->minOccurs);
    }

    public function testDefaultsToAnyNamespace(): void
    {
        $any = new Any();

        self::assertNull($any->id);
        self::assertSame([WildcardNamespaceType::ANY->value], $any->namespace);
        self::assertNull($any->processContents);
        self::assertNull($any->maxOccurs);
        self::assertNull($any->minOccurs);
    }

    public function testNormalizesSingleEnumAndStringNamespaces(): void
    {
        self::assertSame([Namespaces::CAC->value], (new Any(namespace: Namespaces::CAC))->namespace);
        self::assertSame(['##local'], (new Any(namespace: '##local'))->namespace);
        self::assertSame(
            [WildcardNamespaceType::TARGET->value, 'urn:example:other'],
            (new Any(namespace: [WildcardNamespaceType::TARGET, 'urn:example:other']))->namespace,
        );
    }

    public function testEmptyNamespaceListDefaultsToAny(): void
    {
        self::assertSame([WildcardNamespaceType::ANY->value], (new Any(namespace: []))->namespace);
    }

    public function testNormalizesStringProcessContents(): void
    {
        self::assertSame(ProcessContentsType::SKIP, (new Any(processContents: 'skip'))->processContents);
        self::assertSame(ProcessContentsType::LAX, (new Any(processContents: 'lax'))->processContents);
        self::assertSame(ProcessContentsType::STRICT, (new Any(processContents: 'strict'))->processContents);
    }

    public function testRejectsInvalidProcessContents(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid processContents "sometimes"');

        new Any(processContents: 'sometimes');
    }

    public function testRejectsInvalidNamespaceToken(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid wildcard namespace constraint "##unknown"');

        new Any(namespace: '##unknown');
    }

    public function testAttributeTargetsProperty(): void
    {
        $attribute = (new ReflectionClass(Any::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_PROPERTY, $attribute->newInstance()->flags);
    }

    public function testProcessContentsTypeHasXsdValues(): void
    {
        self::assertSame('skip', ProcessContentsType::SKIP->value);
        self::assertSame('lax', ProcessContentsType::LAX->value);
        self::assertSame('strict', ProcessContentsType::STRICT->value);
    }

    public function testWildcardNamespaceTypeHasXsdValues(): void
    {
        self::assertSame('##any', WildcardNamespaceType::ANY->value);
        self::assertSame('##other', WildcardNamespaceType::OTHER->value);
        self::assertSame('##local', WildcardNamespaceType::LOCAL->value);
        self::assertSame('##targetNamespace', WildcardNamespaceType::TARGET->value);
    }
}
