<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'ParagraphType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestParagraph')]
#[Xsd\MixedContent]
final readonly class TestMixedParagraphType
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
