<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Xsd\AnyAttribute;
use MMNewmedia\Xsd\ProcessContentsType;
use MMNewmedia\Xsd\WildcardNamespaceType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;

final class AnyAttributeTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $anyAttribute = new AnyAttribute(
            namespace: [Namespaces::CBC, 'urn:example:other'],
            id: 'any-attribute-id',
            processContents: ProcessContentsType::LAX,
        );

        self::assertSame([Namespaces::CBC->value, 'urn:example:other'], $anyAttribute->namespace);
        self::assertSame('any-attribute-id', $anyAttribute->id);
        self::assertSame(ProcessContentsType::LAX, $anyAttribute->processContents);
    }

    public function testDefaultsToAnyNamespaceAndStrictProcessContents(): void
    {
        $anyAttribute = new AnyAttribute();

        self::assertSame([WildcardNamespaceType::ANY->value], $anyAttribute->namespace);
        self::assertNull($anyAttribute->id);
        self::assertSame(ProcessContentsType::STRICT, $anyAttribute->processContents);
    }

    public function testNormalizesSingleEnumAndStringNamespaces(): void
    {
        self::assertSame([Namespaces::CAC->value], (new AnyAttribute(namespace: Namespaces::CAC))->namespace);
        self::assertSame(['##other'], (new AnyAttribute(namespace: '##other'))->namespace);
        self::assertSame(
            [WildcardNamespaceType::TARGET->value, 'urn:example:other'],
            (new AnyAttribute(namespace: [WildcardNamespaceType::TARGET, 'urn:example:other']))->namespace,
        );
    }

    public function testEmptyNamespaceListDefaultsToAny(): void
    {
        self::assertSame(
            [WildcardNamespaceType::ANY->value],
            (new AnyAttribute(namespace: []))->namespace,
        );
    }

    public function testNormalizesStringProcessContents(): void
    {
        self::assertSame(
            ProcessContentsType::SKIP,
            (new AnyAttribute(processContents: 'skip'))->processContents,
        );
        self::assertSame(
            ProcessContentsType::STRICT,
            (new AnyAttribute(processContents: null))->processContents,
        );
    }

    public function testRejectsInvalidProcessContents(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid processContents "sometimes"');

        new AnyAttribute(processContents: 'sometimes');
    }

    public function testRejectsInvalidNamespaceToken(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid wildcard namespace constraint "##unknown"');

        new AnyAttribute(namespace: '##unknown');
    }

    public function testAttributeTargetsProperty(): void
    {
        $attribute = (new ReflectionClass(AnyAttribute::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_PROPERTY, $attribute->newInstance()->flags);
    }
}
