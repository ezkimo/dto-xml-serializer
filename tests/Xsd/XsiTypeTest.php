<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Xsd\XsiType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;

final class XsiTypeTest extends TestCase
{
    public function testArgumentsDefaultToNull(): void
    {
        $xsiType = new XsiType();

        self::assertNull($xsiType->name);
        self::assertNull($xsiType->namespace);
    }

    public function testConstructorAssignsNameAndNamespace(): void
    {
        $xsiType = new XsiType(name: 'CT_Anspruchsteller', namespace: 'urn:example:claim');

        self::assertSame('CT_Anspruchsteller', $xsiType->name);
        self::assertSame('urn:example:claim', $xsiType->namespace);
    }

    public function testBackedEnumNamespaceIsConvertedToItsValue(): void
    {
        $xsiType = new XsiType(namespace: Namespaces::CLAIM);

        self::assertSame(Namespaces::CLAIM->value, $xsiType->namespace);
    }

    public function testAttributeTargetsClass(): void
    {
        $attribute = (new ReflectionClass(XsiType::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_CLASS, $attribute->newInstance()->flags);
    }

    public function testIsUsableOnClass(): void
    {
        $object = new #[XsiType(name: 'CustomType', namespace: Namespaces::CLAIM)] class {
        };

        $attribute = (new ReflectionObject($object))->getAttributes(XsiType::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame('CustomType', $attribute->newInstance()->name);
        self::assertSame(Namespaces::CLAIM->value, $attribute->newInstance()->namespace);
    }
}
