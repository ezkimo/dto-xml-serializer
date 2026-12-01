<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestComplexWildcard')]
final readonly class TestComplexWildcardAttributeType
{
    public function __construct(
        #[Xsd\Attribute(name: 'version', type: 'xsd:string', use: Xsd\AttributeUseType::OPTIONAL)]
        public ?string $version = null,
        #[Xsd\AnyAttribute]
        public array $extraAttributes = [],
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'ID', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $id = 'ID-1',
    ) {}
}
