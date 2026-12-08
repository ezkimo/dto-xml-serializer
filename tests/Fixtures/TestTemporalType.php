<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use DateTimeImmutable;
use MMNewmedia\Xsd;
use SplObjectStorage;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestTemporal', type: TestTemporalType::class)]
final readonly class TestTemporalType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::INV, name: 'CreatedAt', type: 'xsd:dateTime')]
        #[Xsd\Sequence(position: 1)]
        public DateTimeImmutable $createdAt,
        #[Xsd\Element(namespace: Namespaces::INV, name: 'DueDate', type: 'xsd:date')]
        #[Xsd\Sequence(position: 2)]
        public DateTimeImmutable $dueDate,
        #[Xsd\Element(namespace: Namespaces::INV, name: 'WrappedCreatedAt', type: DateTimeType::class)]
        #[Xsd\Sequence(position: 3)]
        public DateTimeType $wrappedCreatedAt,
        #[Xsd\Element(namespace: Namespaces::INV, name: 'WrappedDueDate', type: DateType::class)]
        #[Xsd\Sequence(position: 4)]
        public DateType $wrappedDueDate,
        /**
         * @var SplObjectStorage<DateTimeImmutable, mixed>
         */
        #[Xsd\Element(namespace: Namespaces::INV, name: 'Checkpoint', maxOccurs: 99, type: 'xsd:dateTime')]
        #[Xsd\Sequence(position: 5)]
        public SplObjectStorage $checkpoints,
        #[Xsd\Attribute(name: 'UpdatedAt', type: 'xsd:dateTime')]
        public DateTimeImmutable $updatedAt,
        #[Xsd\Attribute(name: 'ValidUntil', type: 'xsd:date')]
        public DateTimeImmutable $validUntil,
    ) {}
}
