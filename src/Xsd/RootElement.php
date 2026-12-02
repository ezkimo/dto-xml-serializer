<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

use Attribute;
use BackedEnum;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RootElement extends Element
{
    public ?string $substitutionGroup;

    public function __construct(
        ?bool $abstract = null,
        ?string $block = null,
        ?string $default = null,
        ?string $final = null,
        ?string $fixed = null,
        ?string $id = null,
        ?int $maxOccurs = null,
        ?int $minOccurs = null,
        ?BackedEnum $namespace = null,
        ?string $name = null,
        ?bool $nillable = null,
        ?string $ref = null,
        ?string $type = null,
        BackedEnum|string|null $substitutionGroup = null,
    ) {
        parent::__construct(
            $abstract,
            $block,
            $default,
            $final,
            $fixed,
            $id,
            $maxOccurs,
            $minOccurs,
            $namespace,
            $name,
            $nillable,
            $ref,
            $type,
        );

        $this->substitutionGroup = $substitutionGroup instanceof BackedEnum
            ? $substitutionGroup->value
            : $substitutionGroup;
    }
}
