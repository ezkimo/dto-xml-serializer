<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'CodeOrNumber')]
#[Xsd\UnionType(memberTypes: [PatternType::class, 'xsd:int'])]
final class CodeOrNumberType implements ValueableInterface
{
    use ValueableTrait;
}
