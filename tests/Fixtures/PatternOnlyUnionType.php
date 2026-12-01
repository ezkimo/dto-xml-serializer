<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'PatternOnlyUnion')]
#[Xsd\UnionType(memberTypes: [PatternType::class])]
final class PatternOnlyUnionType implements ValueableInterface
{
    use ValueableTrait;
}
