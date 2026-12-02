<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CT_BaseParty')]
#[Xsd\Schema(targetNamespace: Namespaces::BASIS)]
abstract readonly class TestXsiBaseType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::BASIS, name: 'Name', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $name,
    ) {}
}
