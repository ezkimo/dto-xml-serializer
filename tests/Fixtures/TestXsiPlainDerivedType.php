<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CT_PlainParty')]
#[Xsd\Schema(targetNamespace: Namespaces::CLAIM)]
final readonly class TestXsiPlainDerivedType extends TestXsiBaseType
{
}
