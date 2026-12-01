<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use DOMElement;
use MMNewmedia\Xsd;
use SplObjectStorage;

#[Xsd\ComplexType]
#[Xsd\Schema(
    targetNamespace: 'urn:example:invoice',
    xmlns: 'urn:example:invoice',
)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestWildcard', type: TestWildcardType::class)]
final readonly class TestWildcardType
{
    /**
     * @param SplObjectStorage<DOMElement, mixed> $localExtensions
     * @param list<DOMElement> $extensions
     */
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'ID', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $id,
        #[Xsd\Any(
            namespace: [Namespaces::CBC, Namespaces::CAC],
            processContents: Xsd\ProcessContentsType::LAX,
            minOccurs: 1,
            maxOccurs: 2,
        )]
        #[Xsd\Sequence(position: 2)]
        public array $extensions,
        #[Xsd\Any(
            namespace: Xsd\WildcardNamespaceType::TARGET,
            minOccurs: 0,
            maxOccurs: 1,
        )]
        #[Xsd\Sequence(position: 3)]
        public ?DOMElement $targetExtension = null,
        #[Xsd\Any(
            namespace: Xsd\WildcardNamespaceType::LOCAL,
            minOccurs: 0,
            maxOccurs: 2,
        )]
        #[Xsd\Sequence(position: 4)]
        public SplObjectStorage $localExtensions = new SplObjectStorage(),
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Leaf', type: TestWildcardLeafType::class)]
        #[Xsd\Sequence(position: 5)]
        public ?TestWildcardLeafType $leaf = null,
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'TargetLeaf', type: TestTargetWildcardLeafType::class)]
        #[Xsd\Sequence(position: 6)]
        public ?TestTargetWildcardLeafType $targetLeaf = null,
    ) {}
}
