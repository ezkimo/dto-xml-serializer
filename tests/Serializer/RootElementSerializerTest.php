<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestSubstitutionCreditNoteRoot;
use MMNewmedia\Tests\Fixtures\TestSubstitutionDebitNoteRoot;
use PHPUnit\Framework\TestCase;

final class RootElementSerializerTest extends TestCase
{
    public function testXmlUsesMemberElementNameNotSubstitutionGroupHead(): void
    {
        $serializer = new XmlDtoSerializer();
        $serializer->setNamespaces(Namespaces::class);

        $xml = $serializer->serialize(new TestSubstitutionCreditNoteRoot());

        self::assertStringContainsString('<inv:CreditNote', $xml);
        self::assertStringNotContainsString('<inv:Invoice', $xml);
    }

    public function testXmlUsesMemberElementNameForEnumSubstitutionGroup(): void
    {
        $serializer = new XmlDtoSerializer();
        $serializer->setNamespaces(Namespaces::class);

        $xml = $serializer->serialize(new TestSubstitutionDebitNoteRoot());

        self::assertStringContainsString('<inv:DebitNote', $xml);
        self::assertStringNotContainsString('<inv:Invoice', $xml);
    }

    public function testJsonOutputIsUnchangedBySubstitutionGroup(): void
    {
        $serializer = new JsonDtoSerializer([
            'CreditNote' => TestSubstitutionCreditNoteRoot::class,
        ]);

        $data = json_decode(
            $serializer->serialize(new TestSubstitutionCreditNoteRoot()),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(['CreditNote' => []], $data);
    }
}
