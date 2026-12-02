<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

use Attribute;

/**
 * Declares a class-level cross-field assertion.
 *
 * The attribute is repeatable. All assertions of a class (including the ones
 * declared on parent classes) must pass.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Assertion
{
    /**
     * @param class-string<AssertionInterface> $assertion
     */
    public function __construct(
        public string $assertion,
        public ?string $message = null,
        public ?string $id = null,
    ) {}
}
