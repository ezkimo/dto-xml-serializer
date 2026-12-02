<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CT_Anspruchsteller')]
#[Xsd\Schema(targetNamespace: Namespaces::CLAIM)]
#[Xsd\XsiType]
final readonly class TestXsiDerivedType extends TestXsiBaseType
{
    public function __construct(
        string $name,
        #[Xsd\Element(namespace: Namespaces::CLAIM, name: 'Role', type: 'xsd:string')]
        #[Xsd\Sequence(position: 2)]
        public string $role = '',
    ) {
        parent::__construct($name);
    }
}
