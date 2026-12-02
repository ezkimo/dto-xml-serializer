<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

/**
 * Provides check() as an instance method instead of a static method.
 */
final readonly class TestNonStaticCheckAssertion
{
    public function check(object $dto): bool
    {
        return true;
    }
}
