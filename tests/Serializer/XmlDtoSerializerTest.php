<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestInvoiceType;
use PHPUnit\Framework\TestCase;

use function strpos;

final class XmlDtoSerializerTest extends TestCase
{
    private XmlDtoSerializer $serializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->serializer = new XmlDtoSerializer();
        $this->serializer->setNamespaces(Namespaces::class);
    }

    public function testSerializeRootElementAndNamespaceDeclarations(): void
    {
        $xml = $this->serializer->serialize(JsonDtoSerializerTest::invoice());

        self::assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        self::assertStringContainsString('<inv:TestInvoice', $xml);
        self::assertStringContainsString('xmlns:inv="urn:example:invoice"', $xml);
        self::assertStringContainsString('xmlns:cac="urn:example:commonaggregate"', $xml);

        // Only namespaces actually used by the document are declared.
        self::assertStringNotContainsString('xmlns:cbc=', $xml);
        self::assertStringNotContainsString('xmlns:udt=', $xml);
        self::assertStringNotContainsString('xmlns:ext=', $xml);
    }

    public function testSerializeDeclaresPropertyNamespacesWhenEnabled(): void
    {
        $this->serializer->setUsePropertyNamespaces(true);
        $xml = $this->serializer->serialize(JsonDtoSerializerTest::invoice());

        self::assertStringContainsString('xmlns:cbc="urn:example:commonbasic"', $xml);
        self::assertStringContainsString('<cbc:ID>RE-42</cbc:ID>', $xml);
    }

    public function testSerializeChildrenInheritEnclosingTypesTargetNamespace(): void
    {
        $xml = $this->serializer->serialize(JsonDtoSerializerTest::invoice());

        self::assertStringContainsString('<inv:ID>RE-42</inv:ID>', $xml);
        self::assertStringContainsString('<inv:IssueDate>2025-08-20</inv:IssueDate>', $xml);
        self::assertStringContainsString('<inv:CopyIndicator>true</inv:CopyIndicator>', $xml);
        self::assertStringContainsString('<inv:PayableAmount currencyID="EUR">199.90</inv:PayableAmount>', $xml);
        self::assertStringContainsString('<inv:InvoiceTypeCode listID="100">380</inv:InvoiceTypeCode>', $xml);
        self::assertStringContainsString('<inv:BuyerParty>', $xml);
        self::assertStringContainsString('<cac:PartyName>Acme GmbH</cac:PartyName>', $xml);
        self::assertStringContainsString('<cac:PartyRole listID="305">Buyer</cac:PartyRole>', $xml);
    }

    public function testSerializeCollectionsRepeatsElements(): void
    {
        $xml = $this->serializer->serialize(JsonDtoSerializerTest::invoice());

        self::assertSame(2, substr_count($xml, '<inv:Note>'));
        self::assertStringContainsString('<inv:Note>first note</inv:Note>', $xml);
        self::assertStringContainsString('<inv:Note>second note</inv:Note>', $xml);
        self::assertSame(2, substr_count($xml, '<inv:AdditionalParty>'));
        self::assertStringContainsString('<cac:PartyRole listID="407">Agent</cac:PartyRole>', $xml);
        self::assertStringContainsString('<cac:PartyRole listID="408">Sub</cac:PartyRole>', $xml);
    }

    public function testSerializeRespectsSequencePositions(): void
    {
        $xml = $this->serializer->serialize(JsonDtoSerializerTest::invoice());

        $positions = array_map(
            /**
             * @return false|int
             *
             * @psalm-return false|int<0, max>
             */
            fn(string $needle): int|false => strpos($xml, $needle),
            ['<inv:ID', '<inv:IssueDate', '<inv:CopyIndicator', '<inv:PayableAmount', '<inv:InvoiceTypeCode', '<inv:BuyerParty', '<inv:Note', '<inv:AdditionalParty']
        );

        self::assertSame($positions, (function (array $values): array {
            $sorted = $values;
            sort($sorted);

            return $sorted;
        })($positions));
    }

    public function testUsePropertyNamespacesGivesElementNamespacesPrecedence(): void
    {
        $this->serializer->setUsePropertyNamespaces(true);
        $xml = $this->serializer->serialize(JsonDtoSerializerTest::invoice());

        self::assertStringContainsString('<cbc:ID>RE-42</cbc:ID>', $xml);
        self::assertStringContainsString('<cac:BuyerParty>', $xml);
        self::assertStringContainsString('<cbc:PartyName>Acme GmbH</cbc:PartyName>', $xml);
        self::assertStringContainsString('<cbc:PartyRole listID="305">Buyer</cbc:PartyRole>', $xml);
        self::assertStringContainsString('<cbc:Note>first note</cbc:Note>', $xml);
        self::assertStringContainsString('<cac:AdditionalParty>', $xml);
    }

    public function testSerializeRequiresElementAttributeOnRoot(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Missing #[RootElement] attribute');

        $serializer = new XmlDtoSerializer();
        $serializer->serialize(new \stdClass());
    }

    public function testSerializeEscapesXmlSpecialCharactersInSimpleValues(): void
    {
        $invoice = JsonDtoSerializerTest::invoice();
        $invoice->id->setValue('RE-42 & <"\'">');
        $invoice->buyerParty->partyName->setValue('Muster & Co. KG <"\'">');

        /** @var \SplObjectStorage<\MMNewmedia\Tests\Fixtures\NoteType, mixed> $notes */
        $notes = new \SplObjectStorage();
        foreach (['first & <"\'"> note', 'second & <"\'"> note'] as $text) {
            $note = new \MMNewmedia\Tests\Fixtures\NoteType();
            $note->setValue($text);
            $notes->offsetSet($note);
        }
        $invoice = new TestInvoiceType(
            $invoice->id,
            $invoice->issueDate,
            $invoice->copyIndicator,
            $invoice->payableAmount,
            $invoice->invoiceTypeCode,
            $invoice->buyerParty,
            $notes,
            $invoice->additionalParty,
        );

        $warnings = [];
        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = [$severity, $message];
            return true;
        });
        try {
            $xml = $this->serializer->serialize($invoice);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $warnings, 'Serialization must not emit PHP warnings.');
        self::assertStringContainsString('<inv:ID>RE-42 &amp; &lt;"\'"&gt;</inv:ID>', $xml);
        self::assertStringContainsString('<cac:PartyName>Muster &amp; Co. KG &lt;"\'"&gt;</cac:PartyName>', $xml);
        self::assertStringContainsString('<inv:Note>first &amp; &lt;"\'"&gt; note</inv:Note>', $xml);
        self::assertStringContainsString('<inv:Note>second &amp; &lt;"\'"&gt; note</inv:Note>', $xml);

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('inv', 'urn:example:invoice');
        $xpath->registerNamespace('cac', 'urn:example:commonaggregate');

        self::assertSame('RE-42 & <"\'">', $xpath->evaluate('string(/inv:TestInvoice/inv:ID)'));
        self::assertSame('Muster & Co. KG <"\'">', $xpath->evaluate('string(/inv:TestInvoice/inv:BuyerParty/cac:PartyName)'));
        $noteNodes = $xpath->query('/inv:TestInvoice/inv:Note');
        self::assertNotFalse($noteNodes);
        self::assertSame(2, $noteNodes->length);

        $firstNote = $noteNodes->item(0);
        $secondNote = $noteNodes->item(1);
        self::assertInstanceOf(\DOMNode::class, $firstNote);
        self::assertInstanceOf(\DOMNode::class, $secondNote);
        self::assertSame('first & <"\'"> note', $firstNote->textContent);
        self::assertSame('second & <"\'"> note', $secondNote->textContent);
    }
}