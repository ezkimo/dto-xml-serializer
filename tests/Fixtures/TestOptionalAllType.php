<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'OptionalAddressType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestOptionalAll')]
#[Xsd\All(minOccurs: 0)]
final readonly class TestOptionalAllType
{
    public function __construct(
        #[Xsd\Element(name: 'Street', type: 'xsd:string')]
        public ?string $street = null,

        #[Xsd\Element(name: 'City', type: 'xsd:string')]
        public ?string $city = null,
    ) {}
}
