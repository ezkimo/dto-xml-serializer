<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'DisabledParagraphType', mixed: true)]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestDisabledParagraph')]
#[Xsd\MixedContent(value: false)]
final readonly class TestDisabledMixedType
{
    public function __construct(
        #[Xsd\Text]
        #[Xsd\Sequence(position: 1)]
        public ?string $leadText = null,

        #[Xsd\Element(namespace: Namespaces::CBC, name: 'Bold', type: 'xsd:string')]
        #[Xsd\Sequence(position: 2)]
        public ?string $bold = null,

        #[Xsd\Text]
        #[Xsd\Sequence(position: 3)]
        public ?string $tailText = null,
    ) {}
}
