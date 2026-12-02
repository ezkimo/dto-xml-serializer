<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'ClaimType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestXsiClaim')]
final readonly class TestXsiContainerType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::BASIS, name: 'Party', type: TestXsiBaseType::class)]
        #[Xsd\Sequence(position: 1)]
        public TestXsiBaseType $party,
    ) {}
}
