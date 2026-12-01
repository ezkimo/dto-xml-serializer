<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

use Attribute;
use BackedEnum;

/**
 * Deklariert einen XSD SimpleType als Union (`xs:union`):
 *
 * ```xml
 * <xs:simpleType name="CodeOrNumber">
 *   <xs:union memberTypes="CodeType xs:int"/>
 * </xs:simpleType>
 * ```
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
final readonly class UnionType
{
    /**
     * @param null|string $id Eindeutige ID des Unionstyps
     * @param array<array-key, BackedEnum|string> $memberTypes Geordnete Mitgliedstypen
     */
    public function __construct(
        public ?string $id = null,
        public array $memberTypes = [],
    ) {}
}
