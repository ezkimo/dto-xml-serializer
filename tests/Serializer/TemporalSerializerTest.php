<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use DateTimeImmutable;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\DateType;
use MMNewmedia\Tests\Fixtures\DateTimeType;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestTemporalType;
use PHPUnit\Framework\TestCase;
use SplObjectStorage;

final class TemporalSerializerTest extends TestCase
{
    private XmlDtoSerializer $serializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->serializer = new XmlDtoSerializer();
        $this->serializer->setNamespaces(Namespaces::class);
    }

    public function testSerializesRawDateTimeElementsForDateAndDateTimeTypes(): void
    {
        $xml = $this->serializer->serialize($this->dto());

        self::assertStringContainsString(
            '<inv:CreatedAt>2024-01-15T12:00:00+00:00</inv:CreatedAt>',
            $xml,
        );
        self::assertStringContainsString('<inv:DueDate>2024-01-15</inv:DueDate>', $xml);
    }

    public function testSerializesRawDateTimeAttributesForDateAndDateTimeTypes(): void
    {
        $xml = $this->serializer->serialize($this->dto());

        self::assertStringContainsString('UpdatedAt="2024-01-15T12:00:00+00:00"', $xml);
        self::assertStringContainsString('ValidUntil="2024-01-15"', $xml);
    }

    public function testSerializesValueableDateTimeWrappersAccordingToBaseType(): void
    {
        $xml = $this->serializer->serialize($this->dto());

        self::assertStringContainsString(
            '<inv:WrappedCreatedAt>2024-01-15T12:00:00+00:00</inv:WrappedCreatedAt>',
            $xml,
        );
        self::assertStringContainsString('<inv:WrappedDueDate>2024-01-15</inv:WrappedDueDate>', $xml);
    }

    public function testSerializesRawDateTimeValuesInCollections(): void
    {
        $xml = $this->serializer->serialize($this->dto());

        self::assertSame(2, substr_count($xml, '<inv:Checkpoint>'));
        self::assertStringContainsString(
            '<inv:Checkpoint>2024-01-15T12:00:00+00:00</inv:Checkpoint>',
            $xml,
        );
        self::assertStringContainsString(
            '<inv:Checkpoint>2024-01-16T08:30:00+00:00</inv:Checkpoint>',
            $xml,
        );
    }

    private function dto(): TestTemporalType
    {
        $createdAt = new DateTimeImmutable('2024-01-15T12:00:00+00:00');

        $wrappedDateTime = new DateTimeType();
        $wrappedDateTime->setValue($createdAt);

        $wrappedDate = new DateType();
        $wrappedDate->setValue($createdAt);

        /** @var SplObjectStorage<DateTimeImmutable, mixed> $checkpoints */
        $checkpoints = new SplObjectStorage();
        $checkpoints->offsetSet(new DateTimeImmutable('2024-01-15T12:00:00+00:00'));
        $checkpoints->offsetSet(new DateTimeImmutable('2024-01-16T08:30:00+00:00'));

        return new TestTemporalType(
            $createdAt,
            $createdAt,
            $wrappedDateTime,
            $wrappedDate,
            $checkpoints,
            $createdAt,
            $createdAt,
        );
    }
}
