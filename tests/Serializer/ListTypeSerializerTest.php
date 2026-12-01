<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use DOMDocument;
use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\CodeListType;
use MMNewmedia\Tests\Fixtures\IntCodeListType;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\OverrideCodeListType;
use MMNewmedia\Tests\Fixtures\PatternType;
use MMNewmedia\Tests\Fixtures\TestIntListType;
use MMNewmedia\Tests\Fixtures\TestListType;
use MMNewmedia\Tests\Fixtures\TestUnknownListType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ListTypeSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer();
        $this->jsonSerializer->setRootClasses([
            'TestList' => TestListType::class,
            'TestIntList' => TestIntListType::class,
        ]);
    }

    public function testXmlSerializeJoinsListItemsWithSingleSpaces(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto());

        self::assertStringContainsString('<inv:Codes>ABC DEF</inv:Codes>', $xml);
        self::assertStringContainsString('<inv:Codes2>GHI JKL</inv:Codes2>', $xml);
        self::assertStringContainsString('<inv:Names>CODE_A CODE_B</inv:Names>', $xml);
        self::assertStringContainsString('<inv:Override>MNO</inv:Override>', $xml);
    }

    public function testXmlSerializeEmitsEmptyStringForEmptyList(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto());

        $dom = new DOMDocument();
        $dom->loadXML($xml);

        $nodes = $dom->getElementsByTagNameNS(Namespaces::INV->value, 'Empty');
        self::assertSame(1, $nodes->count());
        self::assertSame('', $nodes->item(0)?->textContent);
    }

    public function testClassLevelListWithBuiltinItemTypeCoercesScalars(): void
    {
        $list = new IntCodeListType();
        $list->setValue([1, '2', 3]);
        $dto = new TestIntListType($list);

        $xml = $this->xmlSerializer->serialize($dto);
        self::assertStringContainsString('<inv:Codes>1 2 3</inv:Codes>', $xml);

        $data = json_decode($this->jsonSerializer->serialize($dto), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['TestIntList' => ['Codes' => [1, 2, 3]]], $data);

        $restored = $this->jsonSerializer->unserialize(json_encode($data, JSON_THROW_ON_ERROR));
        self::assertInstanceOf(TestIntListType::class, $restored);
        self::assertSame([1, 2, 3], $restored->codes->getValue());
    }

    public function testUnknownListItemTypeIsAConfigurationError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown list item type "No\\Such\\Type".');

        $this->xmlSerializer->serialize(new TestUnknownListType(['ABC']));
    }

    public function testPropertyLevelListTypeOverridesClassLevelDeclaration(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto());
        self::assertStringContainsString('<inv:Override>MNO</inv:Override>', $xml);

        $data = json_decode($this->jsonSerializer->serialize(self::dto()), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['MNO'], $data['TestList']['Override']);
    }

    public function testXmlSerializeRejectsInvalidListItem(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value 'abc' does not match pattern '^[A-Z]{3}$'.");

        $this->xmlSerializer->serialize(self::dto(['abc']));
    }

    public function testJsonSerializeEmitsArrayOfItemValues(): void
    {
        $data = json_decode($this->jsonSerializer->serialize(self::dto()), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(
            [
                'TestList' => [
                    'Codes' => ['ABC', 'DEF'],
                    'Codes2' => ['GHI', 'JKL'],
                    'Empty' => [],
                    'Names' => [' CODE_A ', "CODE_B\t"],
                    'Override' => ['MNO'],
                ],
            ],
            $data
        );
    }

    public function testJsonSerializeRejectsInvalidListItem(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value 'abc' does not match pattern '^[A-Z]{3}$'.");

        $this->jsonSerializer->serialize(self::dto(['abc']));
    }

    public function testJsonUnserializeReconstructsListItems(): void
    {
        $dto = $this->jsonSerializer->unserialize(
            json_encode(
                [
                    'TestList' => [
                        'Codes' => ['ABC', 'DEF'],
                        'Codes2' => ['GHI', 'JKL'],
                        'Empty' => [],
                        'Names' => [' CODE_A ', "CODE_B\t"],
                        'Override' => ['MNO'],
                    ],
                ],
                JSON_THROW_ON_ERROR
            )
        );

        self::assertInstanceOf(TestListType::class, $dto);
        self::assertIsArray($dto->codes->getValue());
        self::assertContainsOnlyInstancesOf(PatternType::class, $dto->codes->getValue());
        self::assertSame('ABC', $dto->codes->getValue()[0]->getValue());
        self::assertSame('DEF', $dto->codes->getValue()[1]->getValue());
        self::assertSame([], $dto->empty->getValue());

        self::assertCount(2, $dto->propertyCodes);
        self::assertInstanceOf(PatternType::class, $dto->propertyCodes[0]);
        self::assertSame('GHI', $dto->propertyCodes[0]->getValue());
        self::assertSame([' CODE_A ', "CODE_B\t"], $dto->names);

        self::assertIsArray($dto->override->getValue());
        self::assertInstanceOf(PatternType::class, $dto->override->getValue()[0]);
        self::assertSame('MNO', $dto->override->getValue()[0]->getValue());
    }

    public function testJsonUnserializeRejectsInvalidListItem(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value 'abc' does not match pattern '^[A-Z]{3}$'.");

        $this->jsonSerializer->unserialize(
            '{"TestList":{"Codes":["abc"],"Codes2":["GHI"],"Empty":[],"Names":["A"],"Override":["MNO"]}}'
        );
    }

    /**
     * @param list<string> $codes
     */
    private static function dto(array $codes = ['ABC', 'DEF']): TestListType
    {
        $codeList = new CodeListType();
        $codeList->setValue(array_map(self::pattern(...), $codes));

        $empty = new CodeListType();
        $empty->setValue([]);

        $override = new OverrideCodeListType();
        $override->setValue([self::pattern('MNO')]);

        return new TestListType(
            $codeList,
            [self::pattern('GHI'), self::pattern('JKL')],
            $empty,
            [' CODE_A ', "CODE_B\t"],
            $override,
        );
    }

    private static function pattern(string $value): PatternType
    {
        $pattern = new PatternType();
        $pattern->setValue($value);

        return $pattern;
    }
}
