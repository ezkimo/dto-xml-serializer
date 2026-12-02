<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestAssertionChildType;
use MMNewmedia\Tests\Fixtures\TestAssertionInvalidClassType;
use MMNewmedia\Tests\Fixtures\TestAssertionInvoice;
use MMNewmedia\Tests\Fixtures\TestAssertionMissingCheckType;
use MMNewmedia\Tests\Fixtures\TestAssertionNestedType;
use MMNewmedia\Tests\Fixtures\TestAssertionNonStaticType;
use MMNewmedia\Tests\Fixtures\TestAssertionOrderType;
use MMNewmedia\Tests\Fixtures\TestAssertionPlainType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_keys;
use function json_decode;

use const JSON_THROW_ON_ERROR;

final class AssertionSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer([
            'TestAssertionInvoice' => TestAssertionInvoice::class,
            'TestAssertionOrder' => TestAssertionOrderType::class,
            'TestAssertionNested' => TestAssertionNestedType::class,
            'TestAssertionPlain' => TestAssertionPlainType::class,
            'TestAssertionChild' => TestAssertionChildType::class,
            'TestAssertionInvalidClass' => TestAssertionInvalidClassType::class,
            'TestAssertionMissingCheck' => TestAssertionMissingCheckType::class,
            'TestAssertionNonStatic' => TestAssertionNonStaticType::class,
        ]);
    }

    public function testXmlSerializesWhenAssertionsPass(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestAssertionInvoice(100.0, 100.0, 'EUR'));

        self::assertStringContainsString('<inv:TestAssertionInvoice', $xml);
        self::assertStringContainsString('<inv:Currency>EUR</inv:Currency>', $xml);
    }

    public function testXmlRejectsFailingAmountAssertionWithCustomMessage(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('netAmount must not exceed grossAmount.');

        $this->xmlSerializer->serialize(new TestAssertionInvoice(100.0, 50.0, 'EUR'));
    }

    public function testXmlRejectsFailingCurrencyAssertionWithCustomMessage(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('currency must be EUR or USD.');

        $this->xmlSerializer->serialize(new TestAssertionInvoice(100.0, 100.0, 'GBP'));
    }

    public function testXmlStopsAtFirstFailedAssertion(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('first assertion failed.');

        $this->xmlSerializer->serialize(new TestAssertionOrderType('value'));
    }

    public function testXmlValidatesNestedAssertions(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('netAmount must not exceed grossAmount.');

        $this->xmlSerializer->serialize(
            new TestAssertionNestedType(new TestAssertionInvoice(100.0, 50.0, 'EUR'))
        );
    }

    public function testXmlAcceptsValidNestedAssertions(): void
    {
        $xml = $this->xmlSerializer->serialize(
            new TestAssertionNestedType(new TestAssertionInvoice(100.0, 100.0, 'EUR'))
        );

        self::assertStringContainsString('<inv:TestAssertionNested', $xml);
        self::assertStringContainsString('<inv:Invoice>', $xml);
    }

    public function testXmlAppliesParentAssertionsToChildClasses(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('parent assertion failed.');

        $this->xmlSerializer->serialize(new TestAssertionChildType(false, true));
    }

    public function testXmlAppliesChildAssertionsToChildClasses(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('child assertion failed.');

        $this->xmlSerializer->serialize(new TestAssertionChildType(true, false));
    }

    public function testXmlEvaluatesParentAssertionsBeforeChildAssertions(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('parent assertion failed.');

        $this->xmlSerializer->serialize(new TestAssertionChildType(false, false));
    }

    public function testXmlAcceptsInheritedAssertionsWhenAllPass(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestAssertionChildType(true, true));

        self::assertStringContainsString('<inv:TestAssertionChild', $xml);
    }

    public function testXmlRejectsAssertionClassWithoutInterface(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must implement');

        $this->xmlSerializer->serialize(new TestAssertionInvalidClassType());
    }

    public function testXmlRejectsAssertionClassWithoutCheckMethod(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must provide a public static check() method');

        $this->xmlSerializer->serialize(new TestAssertionMissingCheckType());
    }

    public function testXmlRejectsAssertionClassWithNonStaticCheckMethod(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must provide a public static check() method');

        $this->xmlSerializer->serialize(new TestAssertionNonStaticType());
    }

    public function testXmlIsUnchangedWhenNoAssertionsAreDeclared(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestAssertionPlainType('value'));

        self::assertStringContainsString('<inv:TestAssertionPlain', $xml);
        self::assertStringContainsString('<inv:Value>value</inv:Value>', $xml);
    }

    public function testJsonSerializesWhenAssertionsPass(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(new TestAssertionInvoice(100.0, 100.0, 'EUR')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            ['NetAmount', 'GrossAmount', 'Currency'],
            array_keys($data['TestAssertionInvoice']),
        );
    }

    public function testJsonSerializationRejectsFailingAssertion(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('netAmount must not exceed grossAmount.');

        $this->jsonSerializer->serialize(new TestAssertionInvoice(100.0, 50.0, 'EUR'));
    }

    public function testJsonSerializationValidatesNestedAssertions(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('netAmount must not exceed grossAmount.');

        $this->jsonSerializer->serialize(
            new TestAssertionNestedType(new TestAssertionInvoice(100.0, 50.0, 'EUR'))
        );
    }

    public function testJsonSerializationValidatesInheritedAssertions(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('parent assertion failed.');

        $this->jsonSerializer->serialize(new TestAssertionChildType(false, false));
    }

    public function testJsonDeserializationReturnsValidObjects(): void
    {
        $dto = $this->jsonSerializer->unserialize(
            '{"TestAssertionInvoice":{"NetAmount":100,"GrossAmount":100,"Currency":"EUR"}}'
        );

        self::assertInstanceOf(TestAssertionInvoice::class, $dto);
        self::assertSame(100.0, $dto->netAmount);
        self::assertSame('EUR', $dto->currency);
    }

    public function testJsonDeserializationRejectsFailingAssertion(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('netAmount must not exceed grossAmount.');

        $this->jsonSerializer->unserialize(
            '{"TestAssertionInvoice":{"NetAmount":100,"GrossAmount":50,"Currency":"EUR"}}'
        );
    }

    public function testJsonDeserializationValidatesNestedAssertions(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('netAmount must not exceed grossAmount.');

        $this->jsonSerializer->unserialize(
            '{"TestAssertionNested":{"Invoice":{"NetAmount":100,"GrossAmount":50,"Currency":"EUR"}}}'
        );
    }

    public function testJsonDeserializationRejectsInvalidAssertionDeclaration(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must implement');

        $this->jsonSerializer->unserialize('{"TestAssertionInvalidClass":{}}');
    }

    public function testJsonIsUnchangedWhenNoAssertionsAreDeclared(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(new TestAssertionPlainType('value')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(['TestAssertionPlain' => ['Value' => 'value']], $data);
    }
}
