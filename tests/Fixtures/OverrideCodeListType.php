<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'OverrideCodeListType')]
#[Xsd\ListType(itemType: 'xsd:int')]
final class OverrideCodeListType implements ValueableInterface
{
    use ValueableTrait;
}
