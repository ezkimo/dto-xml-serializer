<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestPropertyDecimal', type: TestPropertyDecimalType::class)]
final readonly class TestPropertyDecimalType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Amount', type: MaxInclusiveType::class)]
        #[Xsd\Sequence(position: 1)]
        #[Xsd\MaxExclusive('10')]
        public MaxInclusiveType $amount,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'ScalarAmount', type: 'xsd:decimal')]
        #[Xsd\Sequence(position: 2)]
        #[Xsd\MaxExclusive('5')]
        public string $scalarAmount,
    ) {}
}
