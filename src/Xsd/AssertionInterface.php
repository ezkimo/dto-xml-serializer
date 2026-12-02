<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

/**
 * Contract for class-level XSD assertion checks.
 *
 * Implementations are referenced by #[Assertion] and are always called
 * statically. They must not mutate the DTO they receive.
 */
interface AssertionInterface
{
    public static function check(object $dto): bool;
}
