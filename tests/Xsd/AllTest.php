<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Xsd\All;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;

final class AllTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $all = new All(id: 'all-id', maxOccurs: 1, minOccurs: 0);

        self::assertSame('all-id', $all->id);
        self::assertSame(1, $all->maxOccurs);
        self::assertSame(0, $all->minOccurs);
    }

    public function testArgumentsDefaultToNull(): void
    {
        $all = new All();

        self::assertNull($all->id);
        self::assertNull($all->maxOccurs);
        self::assertNull($all->minOccurs);
    }

    public function testAttributeTargetsClass(): void
    {
        $attribute = (new ReflectionClass(All::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_CLASS, $attribute->newInstance()->flags);
    }

    public function testIsUsableOnClass(): void
    {
        $object = new #[All(minOccurs: 0)] class {
        };

        $attribute = (new ReflectionObject($object))->getAttributes(All::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(0, $attribute->newInstance()->minOccurs);
    }
}
