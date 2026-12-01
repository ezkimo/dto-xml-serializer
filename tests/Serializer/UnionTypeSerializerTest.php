<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\CodeOrNumberType;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\PatternOnlyUnionType;
use MMNewmedia\Tests\Fixtures\TestEmptyUnionType;
use MMNewmedia\Tests\Fixtures\TestUnionType;
use MMNewmedia\Tests\Fixtures\TestUnknownUnionType;
use MMNewmedia\Tests\Fixtures\TestUnsupportedUnionType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class UnionTypeSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer();
        $this->jsonSerializer->setRootClasses(['TestUnion' => TestUnionType::class]);
    }

    public function testXmlSerializeEmitsFirstMatchingMemberAsLexicalValue(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto());

        self::assertStringContainsString('<inv:CodeOrNumber>ABC</inv:CodeOrNumber>', $xml);
        self::assertStringContainsString('<inv:Property>4711</inv:Property>', $xml);
        self::assertStringContainsString('<inv:FirstMatch>4711</inv:FirstMatch>', $xml);
        self::assertStringContainsString('<inv:IntFirst>4711</inv:IntFirst>', $xml);
        self::assertStringContainsString('<inv:Override>4711</inv:Override>', $xml);
    }

    public function testJsonSerializePreservesFirstMatchingMemberType(): void
    {
        $data = json_decode($this->jsonSerializer->serialize(self::dto()), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(
            [
                'TestUnion' => [
                    'CodeOrNumber' => 'ABC',
                    'Property' => 4711,
                    'FirstMatch' => '4711',
                    'IntFirst' => 4711,
                    'Override' => 4711,
                ],
            ],
            $data
        );
    }

    public function testPropertyLevelUnionTypeOverridesClassLevelDeclaration(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto());
        self::assertStringContainsString('<inv:Override>4711</inv:Override>', $xml);

        $data = json_decode($this->jsonSerializer->serialize(self::dto()), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(4711, $data['TestUnion']['Override']);
    }

    public function testXmlSerializeRejectsValueWithoutMatchingMember(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not match any member type of union');

        $this->xmlSerializer->serialize(self::dto('abc'));
    }

    public function testJsonSerializeRejectsValueWithoutMatchingMember(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not match any member type of union');

        $this->jsonSerializer->serialize(self::dto('abc'));
    }

    public function testJsonUnserializeCoercesToFirstMatchingMemberType(): void
    {
        $dto = $this->jsonSerializer->unserialize(
            json_encode(
                [
                    'TestUnion' => [
                        'CodeOrNumber' => 'ABC',
                        'Property' => 4711,
                        'FirstMatch' => '4711',
                        'IntFirst' => '4711',
                        'Override' => '4711',
                    ],
                ],
                JSON_THROW_ON_ERROR
            )
        );

        self::assertInstanceOf(TestUnionType::class, $dto);
        self::assertSame('ABC', $dto->codeOrNumber->getValue());
        self::assertSame(4711, $dto->property);
        self::assertSame('4711', $dto->firstMatch);
        self::assertSame(4711, $dto->intFirst);
        self::assertSame(4711, $dto->override->getValue());
    }

    public function testJsonUnserializeRejectsValueWithoutMatchingMember(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not match any member type of union');

        $this->jsonSerializer->unserialize(
            '{"TestUnion":{"CodeOrNumber":"abc","Property":4711,"FirstMatch":"4711","IntFirst":"4711","Override":"4711"}}'
        );
    }

    public function testEmptyMemberTypesIsAConfigurationError(): void
    {
        $serializer = new XmlDtoSerializer();
        $serializer->setNamespaces(Namespaces::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Union type requires at least one member type.');

        $serializer->serialize(new TestEmptyUnionType('value'));
    }

    public function testUnsupportedBuiltinMemberTypeIsAConfigurationError(): void
    {
        $serializer = new XmlDtoSerializer();
        $serializer->setNamespaces(Namespaces::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unsupported built-in XSD type "xsd:anyType".');

        $serializer->serialize(new TestUnsupportedUnionType('value'));
    }

    public function testUnknownMemberTypeIsAConfigurationError(): void
    {
        $serializer = new XmlDtoSerializer();
        $serializer->setNamespaces(Namespaces::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown union member type "No\\Such\\Type".');

        $serializer->serialize(new TestUnknownUnionType('value'));
    }

    private static function dto(string $codeOrNumber = 'ABC'): TestUnionType
    {
        $union = new CodeOrNumberType();
        $union->setValue($codeOrNumber);

        $override = new PatternOnlyUnionType();
        $override->setValue(4711);

        return new TestUnionType(
            $union,
            4711,
            '4711',
            '4711',
            $override,
        );
    }
}
