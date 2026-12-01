<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\MaxInclusiveType;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestPropertyDecimalType;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DecimalPropertyFacetSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer();
        $this->jsonSerializer->setRootClasses(['TestPropertyDecimal' => TestPropertyDecimalType::class]);
    }

    public function testXmlSerializeAppliesPropertyLevelMaxExclusive(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto('9.99', '4.99'));

        self::assertStringContainsString('<inv:Amount>9.99</inv:Amount>', $xml);
        self::assertStringContainsString('<inv:ScalarAmount>4.99</inv:ScalarAmount>', $xml);
    }

    public function testXmlSerializeRejectsPropertyLevelMaxExclusiveOnSimpleType(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value '10' is not less than maxExclusive 10.");

        $this->xmlSerializer->serialize(self::dto('10', '4.99'));
    }

    public function testXmlSerializeRejectsPropertyLevelMaxExclusiveOnScalar(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value '5' is not less than maxExclusive 5.");

        $this->xmlSerializer->serialize(self::dto('9.99', '5'));
    }

    public function testJsonSerializeAppliesPropertyLevelMaxExclusive(): void
    {
        $data = json_decode($this->jsonSerializer->serialize(self::dto('9.99', '4.99')), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(
            [
                'TestPropertyDecimal' => [
                    'Amount' => '9.99',
                    'ScalarAmount' => '4.99',
                ],
            ],
            $data
        );
    }

    public function testJsonSerializeRejectsPropertyLevelMaxExclusiveOnSimpleType(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value '10' is not less than maxExclusive 10.");

        $this->jsonSerializer->serialize(self::dto('10', '4.99'));
    }

    public function testJsonUnserializeAppliesPropertyLevelMaxExclusive(): void
    {
        $dto = $this->jsonSerializer->unserialize(
            '{"TestPropertyDecimal":{"Amount":"9.99","ScalarAmount":"4.99"}}'
        );

        self::assertInstanceOf(TestPropertyDecimalType::class, $dto);
        self::assertSame('9.99', $dto->amount->getValue());
        self::assertSame('4.99', $dto->scalarAmount);
    }

    public function testJsonUnserializeRejectsPropertyLevelMaxExclusiveOnScalar(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Value '5' is not less than maxExclusive 5.");

        $this->jsonSerializer->unserialize(
            '{"TestPropertyDecimal":{"Amount":"9.99","ScalarAmount":"5"}}'
        );
    }

    private static function dto(string $amount, string $scalarAmount): TestPropertyDecimalType
    {
        $amountType = new MaxInclusiveType();
        $amountType->setValue($amount);

        return new TestPropertyDecimalType($amountType, $scalarAmount);
    }
}
