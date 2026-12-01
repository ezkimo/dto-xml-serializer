<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'WhitespaceReplaceType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::REPLACE)]
final class WhitespaceReplaceType implements ValueableInterface
{
    use ValueableTrait;
}
