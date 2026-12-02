<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(targetNamespace: Namespaces::CLAIM)]
#[Xsd\RootElement(namespace: Namespaces::CLAIM, name: 'TestXsiUnnamed')]
#[Xsd\XsiType]
final readonly class TestXsiUnnamedType
{
}
