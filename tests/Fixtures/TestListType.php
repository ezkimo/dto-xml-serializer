<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestList', type: TestListType::class)]
final readonly class TestListType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Codes', type: CodeListType::class)]
        #[Xsd\Sequence(position: 1)]
        public CodeListType $codes,
        /**
         * @var list<PatternType|string>
         */
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Codes2', type: PatternType::class)]
        #[Xsd\ListType(itemType: PatternType::class)]
        #[Xsd\Sequence(position: 2)]
        public array $propertyCodes,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Empty', type: CodeListType::class)]
        #[Xsd\Sequence(position: 3)]
        public CodeListType $empty,
        /**
         * @var list<string>
         */
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Names', type: 'xsd:string')]
        #[Xsd\ListType(itemType: 'xsd:string')]
        #[Xsd\Sequence(position: 4)]
        public array $names,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Override', type: OverrideCodeListType::class)]
        #[Xsd\ListType(itemType: PatternType::class)]
        #[Xsd\Sequence(position: 5)]
        public OverrideCodeListType $override,
    ) {}
}
