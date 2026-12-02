<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestDisabledMixedType;
use MMNewmedia\Tests\Fixtures\TestLegacyMixedType;
use MMNewmedia\Tests\Fixtures\TestMixedParagraphType;
use PHPUnit\Framework\TestCase;

final class MixedContentSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);
        $this->xmlSerializer->setUsePropertyNamespaces(true);

        $this->jsonSerializer = new JsonDtoSerializer([
            'TestParagraph' => TestMixedParagraphType::class,
            'TestLegacyParagraph' => TestLegacyMixedType::class,
            'TestDisabledParagraph' => TestDisabledMixedType::class,
        ]);
    }

    public function testXmlEmitsTextNodesAtSequencePositions(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestMixedParagraphType('Hello ', 'world', '!')
        );

        self::assertStringContainsString('Hello ', $xml);
        self::assertStringContainsString('<cbc:Bold>world</cbc:Bold>', $xml);

        $lead = strpos($xml, 'Hello ');
        $bold = strpos($xml, '<cbc:Bold>world</cbc:Bold>');
        $tail = strpos($xml, '!');

        self::assertIsInt($lead);
        self::assertIsInt($bold);
        self::assertIsInt($tail);
        self::assertTrue($lead < $bold);
        self::assertTrue($bold < $tail);
    }

    public function testXmlSkipsNullTextNodes(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestMixedParagraphType(null, 'world', null)
        );

        self::assertStringContainsString('<cbc:Bold>world</cbc:Bold>', $xml);
        self::assertStringNotContainsString('Hello', $xml);
    }

    public function testLegacyComplexTypeMixedStillEmitsTextNodes(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestLegacyMixedType('Hello ', 'world', '!')
        );

        self::assertStringContainsString('Hello ', $xml);
        self::assertStringContainsString('<cbc:Bold>world</cbc:Bold>', $xml);
    }

    public function testMixedContentFalseOverridesLegacyComplexTypeMixed(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestDisabledMixedType('Hello ', 'world', '!')
        );

        self::assertStringNotContainsString('Hello ', $xml);
        self::assertStringNotContainsString('!', $xml);
        self::assertStringContainsString('<cbc:Bold>world</cbc:Bold>', $xml);
    }

    public function testJsonOutputIsUnchangedAndSkipsTextProperties(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(new TestMixedParagraphType('Hello ', 'world', '!')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(['TestParagraph' => ['Bold' => 'world']], $data);
    }

    public function testLegacyJsonOutputIsUnchanged(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(new TestLegacyMixedType('Hello ', 'world', '!')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(['TestLegacyParagraph' => ['Bold' => 'world']], $data);
    }

    public function testDisabledMixedJsonOutputIsUnchanged(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(new TestDisabledMixedType('Hello ', 'world', '!')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(['TestDisabledParagraph' => ['Bold' => 'world']], $data);
    }
}
