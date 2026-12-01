<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestIntList', type: TestIntListType::class)]
final readonly class TestIntListType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Codes', type: IntCodeListType::class)]
        #[Xsd\Sequence(position: 1)]
        public IntCodeListType $codes,
    ) {}
}
