<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleContent]
#[Xsd\Extension(base: 'xsd:string')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
final class TestWildcardLeafType implements ValueableInterface
{
    use ValueableTrait;

    public function __construct(
        #[Xsd\Attribute(name: 'code', type: 'xsd:string', use: Xsd\AttributeUseType::OPTIONAL)]
        public ?string $code = null,
        #[Xsd\AnyAttribute]
        public array $extraAttributes = [],
    ) {}
}
