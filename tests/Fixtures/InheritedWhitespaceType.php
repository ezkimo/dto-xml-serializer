<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'InheritedWhitespaceType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::PRESERVE)]
final class InheritedWhitespaceType extends AbstractWhitespaceType
{
}
