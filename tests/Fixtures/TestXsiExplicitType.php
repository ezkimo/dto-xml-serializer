<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CT_ExplicitParty')]
#[Xsd\Schema(targetNamespace: Namespaces::CLAIM)]
#[Xsd\XsiType(name: 'CT_Explicit', namespace: Namespaces::INV)]
final readonly class TestXsiExplicitType extends TestXsiBaseType
{
    public function __construct(string $name)
    {
        parent::__construct($name);
    }
}
