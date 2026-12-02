<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'RootClaimType')]
#[Xsd\Schema(targetNamespace: Namespaces::CLAIM)]
#[Xsd\RootElement(namespace: Namespaces::CLAIM, name: 'TestXsiRoot')]
#[Xsd\XsiType]
final readonly class TestXsiRootType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CLAIM, name: 'Value', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $value = '',
    ) {}
}
