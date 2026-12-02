<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

/**
 * Provides a valid static check() method but does not implement AssertionInterface.
 */
final readonly class TestNotAnAssertion
{
    public static function check(object $dto): bool
    {
        return true;
    }
}
