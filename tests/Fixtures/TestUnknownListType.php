<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestUnknownList', type: TestUnknownListType::class)]
final readonly class TestUnknownListType
{
    /**
     * @param list<string> $codes
     */
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Codes', type: 'xsd:string')]
        #[Xsd\ListType(itemType: 'No\\Such\\Type')]
        #[Xsd\Sequence(position: 1)]
        public array $codes,
    ) {}
}
