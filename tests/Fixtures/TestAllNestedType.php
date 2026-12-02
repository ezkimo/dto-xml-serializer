<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'NestedAddressType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestNestedAll')]
final readonly class TestAllNestedType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'ID', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $id,

        #[Xsd\Element(namespace: Namespaces::CAC, name: 'Address', type: TestAllType::class)]
        #[Xsd\Sequence(position: 2)]
        public TestAllType $address,
    ) {}
}
