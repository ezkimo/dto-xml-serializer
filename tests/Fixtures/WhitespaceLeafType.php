<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleContent]
#[Xsd\Extension(base: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::PRESERVE)]
final class WhitespaceLeafType implements ValueableInterface
{
    use ValueableTrait;

    public function __construct(
        #[Xsd\Attribute(name: 'code', type: 'xsd:string', use: Xsd\AttributeUseType::OPTIONAL)]
        #[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
        public ?string $code = null,
    ) {}
}
