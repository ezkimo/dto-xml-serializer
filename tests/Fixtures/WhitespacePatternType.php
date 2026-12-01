<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'WhitespacePatternType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
#[Xsd\Pattern('^[A-Z]{3}$')]
final class WhitespacePatternType implements ValueableInterface
{
    use ValueableTrait;
}
