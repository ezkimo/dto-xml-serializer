<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

use Attribute;
use BackedEnum;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class XsiType
{
    public ?string $namespace;

    public function __construct(
        public ?string $name = null,
        BackedEnum|string|null $namespace = null,
    ) {
        $this->namespace = $namespace instanceof BackedEnum ? $namespace->value : $namespace;
    }
}
