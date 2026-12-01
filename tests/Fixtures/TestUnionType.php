<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestUnion', type: TestUnionType::class)]
final readonly class TestUnionType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'CodeOrNumber', type: CodeOrNumberType::class)]
        #[Xsd\Sequence(position: 1)]
        public CodeOrNumberType $codeOrNumber,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Property', type: 'xsd:string')]
        #[Xsd\UnionType(memberTypes: [PatternType::class, 'xsd:int'])]
        #[Xsd\Sequence(position: 2)]
        public string|int $property,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'FirstMatch', type: 'xsd:string')]
        #[Xsd\UnionType(memberTypes: ['xsd:string', 'xsd:int'])]
        #[Xsd\Sequence(position: 3)]
        public string|int $firstMatch,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'IntFirst', type: 'xsd:string')]
        #[Xsd\UnionType(memberTypes: ['xsd:int', 'xsd:string'])]
        #[Xsd\Sequence(position: 4)]
        public string|int $intFirst,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Override', type: PatternOnlyUnionType::class)]
        #[Xsd\UnionType(memberTypes: ['xsd:int'])]
        #[Xsd\Sequence(position: 5)]
        public PatternOnlyUnionType $override,
    ) {}
}
