<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CT_NoNamespace')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestXsiNoNamespace')]
#[Xsd\XsiType]
final readonly class TestXsiNoNamespaceType
{
}
