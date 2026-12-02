<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd\AssertionInterface;

use function in_array;

final readonly class TestCurrencyAssertion implements AssertionInterface
{
    #[\Override]
    public static function check(object $dto): bool
    {
        return $dto instanceof TestAssertionInvoice
            && in_array($dto->currency, ['EUR', 'USD'], true);
    }
}
