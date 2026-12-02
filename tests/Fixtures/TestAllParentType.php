<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'ParentAddressType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestParentAll')]
#[Xsd\All]
final readonly class TestAllParentType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CAC, name: 'Address', type: TestAllType::class)]
        public TestAllType $address,
    ) {}
}
