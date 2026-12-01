<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestUnknownUnion', type: TestUnknownUnionType::class)]
final readonly class TestUnknownUnionType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Value', type: 'xsd:string')]
        #[Xsd\UnionType(memberTypes: ['No\\Such\\Type'])]
        #[Xsd\Sequence(position: 1)]
        public string $value,
    ) {}
}
