<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Xsd\Whitespace;
use MMNewmedia\Xsd\WhitespaceType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class WhitespaceTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $whitespace = new Whitespace(value: WhitespaceType::COLLAPSE, id: 'whitespace-id');

        self::assertSame(WhitespaceType::COLLAPSE, $whitespace->value);
        self::assertSame('whitespace-id', $whitespace->id);
    }

    public function testIdDefaultsToNull(): void
    {
        $whitespace = new Whitespace(WhitespaceType::REPLACE);

        self::assertSame(WhitespaceType::REPLACE, $whitespace->value);
        self::assertNull($whitespace->id);
    }

    public function testAttributeTargetsClassAndProperty(): void
    {
        $attribute = (new ReflectionClass(Whitespace::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(
            Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY,
            $attribute->newInstance()->flags
        );
    }

    public function testWhitespaceTypeHasXsdValues(): void
    {
        self::assertSame('preserve', WhitespaceType::PRESERVE->value);
        self::assertSame('replace', WhitespaceType::REPLACE->value);
        self::assertSame('collapse', WhitespaceType::COLLAPSE->value);
    }
}
