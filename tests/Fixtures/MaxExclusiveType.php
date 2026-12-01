<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'MaxExclusiveType')]
#[Xsd\Restriction(base: 'xsd:decimal')]
#[Xsd\MaxExclusive('100.00')]
final class MaxExclusiveType implements ValueableInterface
{
    use ValueableTrait;
}
