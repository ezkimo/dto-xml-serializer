<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'CodeListType')]
#[Xsd\ListType(itemType: PatternType::class)]
final class CodeListType implements ValueableInterface
{
    use ValueableTrait;
}
