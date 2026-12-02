<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use InvalidArgumentException;
use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestXsiContainerType;
use MMNewmedia\Tests\Fixtures\TestXsiDerivedType;
use MMNewmedia\Tests\Fixtures\TestXsiExplicitType;
use MMNewmedia\Tests\Fixtures\TestXsiNoNamespaceType;
use MMNewmedia\Tests\Fixtures\TestXsiPlainDerivedType;
use MMNewmedia\Tests\Fixtures\TestXsiRootType;
use MMNewmedia\Tests\Fixtures\TestXsiUnnamedType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class XsiTypeSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);
        $this->xmlSerializer->setUsePropertyNamespaces(true);
    }

    public function testNestedElementReceivesXsiTypeFromRuntimeClass(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestXsiContainerType(new TestXsiDerivedType('Max Mustermann', 'Claimant'))
        );

        self::assertStringContainsString(
            'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"',
            $xml,
        );
        self::assertStringContainsString('xmlns:claim="urn:example:claim"', $xml);
        self::assertStringContainsString(
            '<basis:Party xsi:type="claim:CT_Anspruchsteller">',
            $xml,
        );
    }

    public function testXsiTypeNameAndNamespaceDefaultsAreUsed(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestXsiContainerType(new TestXsiDerivedType('Max Mustermann'))
        );

        self::assertStringContainsString('xsi:type="claim:CT_Anspruchsteller"', $xml);
    }

    public function testExplicitNameAndNamespaceOverrideDefaults(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestXsiContainerType(new TestXsiExplicitType('Max Mustermann'))
        );

        self::assertStringContainsString('xsi:type="inv:CT_Explicit"', $xml);
    }

    public function testClassesWithoutXsiTypeKeepTheirOutputUnchanged(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestXsiContainerType(new TestXsiPlainDerivedType('Max Mustermann'))
        );

        self::assertStringNotContainsString('xsi:type', $xml);
        self::assertStringNotContainsString('xmlns:xsi', $xml);
        self::assertStringContainsString('<basis:Party>', $xml);
    }

    public function testRootElementReceivesXsiType(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestXsiRootType('value'));

        self::assertStringContainsString(
            'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"',
            $xml,
        );
        self::assertStringContainsString('<claim:TestXsiRoot', $xml);
        self::assertStringContainsString('xsi:type="claim:RootClaimType"', $xml);
    }

    public function testMissingTypeNameIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('uses #[XsiType] but declares no type name');

        $this->xmlSerializer->serialize(new TestXsiUnnamedType());
    }

    public function testMissingTypeNamespaceIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('uses #[XsiType] but declares no type namespace');

        $this->xmlSerializer->serialize(new TestXsiNoNamespaceType());
    }

    public function testXsiPrefixIsReserved(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('reserved');

        $this->xmlSerializer->setNamespacePrefixes([Namespaces::INV->value => 'xsi']);
    }

    public function testJsonOutputIsUnchanged(): void
    {
        $jsonSerializer = new JsonDtoSerializer([
            'TestXsiClaim' => TestXsiContainerType::class,
        ]);

        $data = json_decode(
            $jsonSerializer->serialize(
                new TestXsiContainerType(new TestXsiDerivedType('Max Mustermann', 'Claimant'))
            ),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame([
            'TestXsiClaim' => [
                'Party' => [
                    'Name' => 'Max Mustermann',
                    'Role' => 'Claimant',
                ],
            ],
        ], $data);
    }
}
