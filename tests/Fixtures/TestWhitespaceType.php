<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestWhitespace', type: TestWhitespaceType::class)]
final readonly class TestWhitespaceType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Collapse', type: WhitespaceCollapseType::class)]
        #[Xsd\Sequence(position: 1)]
        public WhitespaceCollapseType $collapse,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Replace', type: WhitespaceReplaceType::class)]
        #[Xsd\Sequence(position: 2)]
        public WhitespaceReplaceType $replace,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Preserve', type: WhitespacePreserveType::class)]
        #[Xsd\Sequence(position: 3)]
        public WhitespacePreserveType $preserve,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Inherited', type: InheritedWhitespaceType::class)]
        #[Xsd\Sequence(position: 4)]
        public InheritedWhitespaceType $inherited,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Pattern', type: WhitespacePatternType::class)]
        #[Xsd\Sequence(position: 5)]
        public WhitespacePatternType $pattern,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'PropertyOverride', type: WhitespacePreserveType::class)]
        #[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
        #[Xsd\Sequence(position: 6)]
        public WhitespacePreserveType $propertyOverride,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Scalar', type: 'xsd:string')]
        #[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
        #[Xsd\Sequence(position: 7)]
        public string $scalar,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Leaf', type: WhitespaceLeafType::class)]
        #[Xsd\Sequence(position: 8)]
        public WhitespaceLeafType $leaf,
    ) {}
}
