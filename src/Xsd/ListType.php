<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

use Attribute;
use BackedEnum;

/**
 * Deklariert einen XSD SimpleType als Liste (`xs:list`):
 *
 * ```xml
 * <xs:simpleType name="CodeListType">
 *   <xs:list itemType="CodeType"/>
 * </xs:simpleType>
 * ```
 *
 * Die Klasse vermeidet den PHP Schlüsselwort-Namen `list`.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
final readonly class ListType
{
    /**
     * @param null|string $id Eindeutige ID des Listentyps
     * @param BackedEnum|string|null $itemType Simple-Type DTO Klasse oder eingebauter XSD Typ
     */
    public function __construct(
        public ?string $id = null,
        public BackedEnum|string|null $itemType = null,
    ) {}
}
