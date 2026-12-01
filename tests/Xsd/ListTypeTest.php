<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\CurrencyCode;
use MMNewmedia\Tests\Fixtures\PatternType;
use MMNewmedia\Xsd\ListType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class ListTypeTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $listType = new ListType(id: 'list-id', itemType: PatternType::class);

        self::assertSame('list-id', $listType->id);
        self::assertSame(PatternType::class, $listType->itemType);
    }

    public function testDefaultsToNull(): void
    {
        $listType = new ListType();

        self::assertNull($listType->id);
        self::assertNull($listType->itemType);
    }

    public function testItemTypeAcceptsBackedEnum(): void
    {
        $listType = new ListType(itemType: CurrencyCode::EUR);

        self::assertSame(CurrencyCode::EUR, $listType->itemType);
    }

    public function testAttributeTargetsClassAndProperty(): void
    {
        $attribute = (new ReflectionClass(ListType::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(
            Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY,
            $attribute->newInstance()->flags
        );
    }
}
