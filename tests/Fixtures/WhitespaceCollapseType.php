<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'WhitespaceCollapseType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
final class WhitespaceCollapseType implements ValueableInterface
{
    use ValueableTrait;
}
