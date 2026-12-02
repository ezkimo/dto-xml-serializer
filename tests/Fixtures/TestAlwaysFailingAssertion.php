<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd\AssertionInterface;

final readonly class TestAlwaysFailingAssertion implements AssertionInterface
{
    #[\Override]
    public static function check(object $dto): bool
    {
        return false;
    }
}
