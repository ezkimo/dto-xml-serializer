<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd\AssertionInterface;

final readonly class TestParentAssertion implements AssertionInterface
{
    #[\Override]
    public static function check(object $dto): bool
    {
        return $dto instanceof TestAssertionParentType
            && $dto->parentValid === true;
    }
}
