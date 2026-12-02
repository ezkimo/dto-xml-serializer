<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AddressType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\All]
final readonly class TestAllType
{
    public function __construct(
        #[Xsd\Element(name: 'Street', type: 'xsd:string')]
        public string $street,

        #[Xsd\Element(name: 'Zip', type: 'xsd:string', minOccurs: 0)]
        public ?string $zip = null,

        #[Xsd\Element(name: 'City', type: 'xsd:string')]
        public ?string $city = null,
    ) {}
}
