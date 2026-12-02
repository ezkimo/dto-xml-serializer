<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestAllCollectionType;
use MMNewmedia\Tests\Fixtures\TestAllNestedType;
use MMNewmedia\Tests\Fixtures\TestAllParentType;
use MMNewmedia\Tests\Fixtures\TestAllRepeatedGroupType;
use MMNewmedia\Tests\Fixtures\TestAllRepeatedMemberType;
use MMNewmedia\Tests\Fixtures\TestAllType;
use MMNewmedia\Tests\Fixtures\TestOptionalAllType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_keys;
use function strpos;

final class AllSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer([
            'TestAll' => TestAllType::class,
            'TestOptionalAll' => TestOptionalAllType::class,
            'TestNestedAll' => TestAllNestedType::class,
            'TestParentAll' => TestAllParentType::class,
            'TestAllCollection' => TestAllCollectionType::class,
            'TestRepeatedAllGroup' => TestAllRepeatedGroupType::class,
            'TestRepeatedAllMember' => TestAllRepeatedMemberType::class,
        ]);
    }

    public function testXmlSerializesAllMembersInDeclarationOrderWithoutSequence(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestAllNestedType(
            'ID1',
            new TestAllType('Main St', '10115', 'Berlin'),
        ));

        self::assertStringContainsString('<inv:Street>Main St</inv:Street>', $xml);
        self::assertStringContainsString('<inv:Zip>10115</inv:Zip>', $xml);
        self::assertStringContainsString('<inv:City>Berlin</inv:City>', $xml);

        $positions = array_map(
            static fn(string $needle): int|false => strpos($xml, $needle),
            ['<inv:Street', '<inv:Zip', '<inv:City'],
        );
        $sorted = $positions;
        sort($sorted);
        self::assertSame($sorted, $positions);
    }

    public function testXmlSkipsOptionalAllMember(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestAllNestedType(
            'ID1',
            new TestAllType('Main St', null, 'Berlin'),
        ));

        self::assertStringNotContainsString('<inv:Zip', $xml);
        self::assertStringContainsString('<inv:City>Berlin</inv:City>', $xml);
    }

    public function testXmlRejectsMissingRequiredAllMember(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "City" in class');

        $this->xmlSerializer->serialize(new TestAllNestedType(
            'ID1',
            new TestAllType('Main St'),
        ));
    }

    public function testXmlAllowsEmptyOptionalGroup(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestOptionalAllType());

        self::assertStringContainsString('<inv:TestOptionalAll', $xml);
        self::assertStringNotContainsString('<inv:Street', $xml);
        self::assertStringNotContainsString('<inv:City', $xml);
    }

    public function testXmlRequiresMembersWhenOptionalGroupIsPresent(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "City" in class');

        $this->xmlSerializer->serialize(new TestOptionalAllType('Main St'));
    }

    public function testXmlRejectsUnsupportedGroupOccurrences(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid #[All] declaration on class');

        $this->xmlSerializer->serialize(new TestAllRepeatedGroupType('value'));
    }

    public function testXmlRejectsUnsupportedMemberOccurrences(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid #[Element] declaration "value" in #[All] class');

        $this->xmlSerializer->serialize(new TestAllRepeatedMemberType('value'));
    }

    public function testXmlRejectsMultipleCollectionOccurrences(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "Item" in class');

        $this->xmlSerializer->serialize(new TestAllCollectionType(['first', 'second']));
    }

    public function testXmlValidatesNestedAllGroups(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestAllParentType(new TestAllType('Main St', null, 'Berlin')),
        );

        self::assertStringContainsString('<inv:TestParentAll', $xml);
        self::assertStringContainsString('<inv:Address>', $xml);
        self::assertStringContainsString('<inv:City>Berlin</inv:City>', $xml);
    }

    public function testXmlRejectsInvalidNestedAllGroup(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "City" in class');

        $this->xmlSerializer->serialize(
            new TestAllParentType(new TestAllType('Main St')),
        );
    }

    public function testJsonSerializesAllMembersInDeclarationOrder(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(new TestAllType('Main St', '10115', 'Berlin')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(['Street', 'Zip', 'City'], array_keys($data['TestAll']));
    }

    public function testJsonDeserializationAcceptsMembersInAnyOrder(): void
    {
        $dto = $this->jsonSerializer->unserialize(
            '{"TestNestedAll":{"Address":{"City":"Berlin","Street":"Main St"},"ID":"ID1"}}'
        );

        self::assertInstanceOf(TestAllNestedType::class, $dto);
        self::assertSame('ID1', $dto->id);
        self::assertSame('Main St', $dto->address->street);
        self::assertSame('Berlin', $dto->address->city);
        self::assertNull($dto->address->zip);
    }

    public function testJsonRejectsMissingRequiredAllMember(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "City" in class');

        $this->jsonSerializer->serialize(new TestAllType('Main St'));
    }

    public function testJsonDeserializationRejectsMissingRequiredAllMember(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "City" in class');

        $this->jsonSerializer->unserialize('{"TestAll":{"Street":"Main St"}}');
    }

    public function testJsonRejectsMultipleCollectionOccurrences(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('#[All] member "Item" in class');

        $this->jsonSerializer->serialize(new TestAllCollectionType(['first', 'second']));
    }
}
