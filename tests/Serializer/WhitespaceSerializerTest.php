<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\InheritedWhitespaceType;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestWhitespaceType;
use MMNewmedia\Tests\Fixtures\WhitespaceCollapseType;
use MMNewmedia\Tests\Fixtures\WhitespaceLeafType;
use MMNewmedia\Tests\Fixtures\WhitespacePatternType;
use MMNewmedia\Tests\Fixtures\WhitespacePreserveType;
use MMNewmedia\Tests\Fixtures\WhitespaceReplaceType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class WhitespaceSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer();
        $this->jsonSerializer->setRootClasses(['TestWhitespace' => TestWhitespaceType::class]);
    }

    public function testXmlSerializeAppliesWhitespaceRules(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto());

        self::assertStringContainsString('<inv:Collapse>A B</inv:Collapse>', $xml);
        self::assertStringContainsString('<inv:Inherited>A B</inv:Inherited>', $xml);
        self::assertStringContainsString('<inv:Pattern>ABC</inv:Pattern>', $xml);
        self::assertStringContainsString('<inv:PropertyOverride>A B</inv:PropertyOverride>', $xml);
        self::assertStringContainsString('<inv:Scalar>A B</inv:Scalar>', $xml);
        self::assertStringContainsString('<inv:Leaf code="A B">  value  </inv:Leaf>', $xml);
    }

    public function testXmlSerializeRejectsPatternViolationAfterNormalization(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value 'abc' does not match pattern '^[A-Z]{3}$'.");

        $this->xmlSerializer->serialize(self::dto(pattern: '  abc  '));
    }

    public function testJsonSerializeAppliesWhitespaceRules(): void
    {
        $data = json_decode($this->jsonSerializer->serialize(self::dto()), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(
            [
                'TestWhitespace' => [
                    'Collapse' => 'A B',
                    'Replace' => '   A    B   ',
                    'Preserve' => " \t A \n  B \r ",
                    'Inherited' => 'A B',
                    'Pattern' => 'ABC',
                    'PropertyOverride' => 'A B',
                    'Scalar' => 'A B',
                    'Leaf' => ['code' => 'A B', 'value' => '  value  '],
                ],
            ],
            $data
        );
    }

    public function testJsonUnserializeStoresNormalizedValues(): void
    {
        $dto = $this->jsonSerializer->unserialize(
            json_encode(
                [
                    'TestWhitespace' => [
                        'Collapse' => " \t A \n  B \r ",
                        'Replace' => " \t A \n  B \r ",
                        'Preserve' => " \t A \n  B \r ",
                        'Inherited' => "A\tB",
                        'Pattern' => '  ABC  ',
                        'PropertyOverride' => '  A   B  ',
                        'Scalar' => '  A   B  ',
                        'Leaf' => ['code' => '  A   B  ', 'value' => '  value  '],
                    ],
                ],
                JSON_THROW_ON_ERROR
            )
        );

        self::assertInstanceOf(TestWhitespaceType::class, $dto);
        self::assertSame('A B', $dto->collapse->getValue());
        self::assertSame('   A    B   ', $dto->replace->getValue());
        self::assertSame(" \t A \n  B \r ", $dto->preserve->getValue());
        self::assertSame('A B', $dto->inherited->getValue());
        self::assertSame('ABC', $dto->pattern->getValue());
        self::assertSame('A B', $dto->propertyOverride->getValue());
        self::assertSame('A B', $dto->scalar);
        self::assertSame('A B', $dto->leaf->code);
        self::assertSame('  value  ', $dto->leaf->getValue());
    }

    private static function dto(string $pattern = '  ABC  '): TestWhitespaceType
    {
        $collapse = new WhitespaceCollapseType();
        $collapse->setValue(" \t A \n  B \r ");

        $replace = new WhitespaceReplaceType();
        $replace->setValue(" \t A \n  B \r ");

        $preserve = new WhitespacePreserveType();
        $preserve->setValue(" \t A \n  B \r ");

        $inherited = new InheritedWhitespaceType();
        $inherited->setValue("A\tB");

        $patternType = new WhitespacePatternType();
        $patternType->setValue($pattern);

        $propertyOverride = new WhitespacePreserveType();
        $propertyOverride->setValue('  A   B  ');

        $leaf = new WhitespaceLeafType('  A   B  ');
        $leaf->setValue('  value  ');

        return new TestWhitespaceType(
            $collapse,
            $replace,
            $preserve,
            $inherited,
            $patternType,
            $propertyOverride,
            '  A   B  ',
            $leaf,
        );
    }
}
