<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'RepeatedAllType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestRepeatedAllGroup')]
#[Xsd\All(maxOccurs: 2)]
final readonly class TestAllRepeatedGroupType
{
    public function __construct(
        #[Xsd\Element(name: 'Value', type: 'xsd:string')]
        public ?string $value = null,
    ) {}
}
