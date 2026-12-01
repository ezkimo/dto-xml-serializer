<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\PatternType;
use MMNewmedia\Xsd\UnionType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class UnionTypeTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $unionType = new UnionType(id: 'union-id', memberTypes: [PatternType::class, 'xsd:int']);

        self::assertSame('union-id', $unionType->id);
        self::assertSame([PatternType::class, 'xsd:int'], $unionType->memberTypes);
    }

    public function testDefaultsToEmptyMemberTypes(): void
    {
        $unionType = new UnionType();

        self::assertNull($unionType->id);
        self::assertSame([], $unionType->memberTypes);
    }

    public function testAttributeTargetsClassAndProperty(): void
    {
        $attribute = (new ReflectionClass(UnionType::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(
            Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY,
            $attribute->newInstance()->flags
        );
    }
}
