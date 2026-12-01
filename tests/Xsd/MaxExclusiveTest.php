<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Xsd\MaxExclusive;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class MaxExclusiveTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $maxExclusive = new MaxExclusive(value: '100.00', id: 'max-exclusive-id');

        self::assertSame('100.00', $maxExclusive->value);
        self::assertSame('max-exclusive-id', $maxExclusive->id);
    }

    public function testIdDefaultsToNull(): void
    {
        $maxExclusive = new MaxExclusive('100.00');

        self::assertSame('100.00', $maxExclusive->value);
        self::assertNull($maxExclusive->id);
    }

    public function testConstructorAcceptsIntegerFloatAndStringValues(): void
    {
        self::assertSame(100, (new MaxExclusive(100))->value);
        self::assertSame(100.5, (new MaxExclusive(100.5))->value);
        self::assertSame('100.50', (new MaxExclusive('100.50'))->value);
    }

    public function testAttributeTargetsClassAndProperty(): void
    {
        $attribute = (new ReflectionClass(MaxExclusive::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(
            Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY,
            $attribute->newInstance()->flags
        );
    }
}
