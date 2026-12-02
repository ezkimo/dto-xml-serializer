<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CollectionAllType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAllCollection')]
#[Xsd\All]
final readonly class TestAllCollectionType
{
    /**
     * @param list<string> $items
     */
    public function __construct(
        #[Xsd\Element(name: 'Item', type: 'xsd:string')]
        public array $items = [],
    ) {}
}
