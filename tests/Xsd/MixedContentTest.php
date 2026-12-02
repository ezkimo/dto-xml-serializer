<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Xsd\MixedContent;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;

final class MixedContentTest extends TestCase
{
    public function testValueDefaultsToTrue(): void
    {
        self::assertTrue((new MixedContent())->value);
    }

    public function testValueCanBeDisabled(): void
    {
        self::assertFalse((new MixedContent(value: false))->value);
    }

    public function testAttributeTargetsClass(): void
    {
        $attribute = (new ReflectionClass(MixedContent::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_CLASS, $attribute->newInstance()->flags);
    }

    public function testIsUsableOnClass(): void
    {
        $object = new #[MixedContent(value: false)] class {
        };

        $attribute = (new ReflectionObject($object))->getAttributes(MixedContent::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertFalse($attribute->newInstance()->value);
    }
}
