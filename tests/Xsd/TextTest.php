<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Xsd\Text;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;

final class TextTest extends TestCase
{
    public function testAttributeTargetsProperty(): void
    {
        $attribute = (new ReflectionClass(Text::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_PROPERTY, $attribute->newInstance()->flags);
    }

    public function testIsUsableOnProperty(): void
    {
        $object = new class {
            #[Text]
            public ?string $value = null;
        };

        $property = (new ReflectionObject($object))->getProperty('value');
        $attribute = $property->getAttributes(Text::class)[0] ?? null;

        self::assertNotNull($attribute);
    }
}
