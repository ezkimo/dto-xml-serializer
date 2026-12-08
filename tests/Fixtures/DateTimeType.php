<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'DateTimeType')]
#[Xsd\Restriction(base: 'xsd:dateTime')]
final class DateTimeType implements ValueableInterface
{
    use ValueableTrait;
}
