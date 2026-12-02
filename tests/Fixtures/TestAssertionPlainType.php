<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AssertionPlainType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionPlain')]
final readonly class TestAssertionPlainType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::INV, name: 'Value', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $value,
    ) {}
}
