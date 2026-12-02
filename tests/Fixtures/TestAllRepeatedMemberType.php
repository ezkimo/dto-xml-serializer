<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'RepeatedMemberAllType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestRepeatedAllMember')]
#[Xsd\All]
final readonly class TestAllRepeatedMemberType
{
    public function __construct(
        #[Xsd\Element(name: 'Value', type: 'xsd:string', maxOccurs: 2)]
        public ?string $value = null,
    ) {}
}
