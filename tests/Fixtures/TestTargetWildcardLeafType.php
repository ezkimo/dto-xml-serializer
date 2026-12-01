<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleContent]
#[Xsd\Extension(base: 'xsd:string')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
final class TestTargetWildcardLeafType implements ValueableInterface
{
    use ValueableTrait;

    public function __construct(
        #[Xsd\AnyAttribute(namespace: Xsd\WildcardNamespaceType::TARGET)]
        public array $extraAttributes = [],
    ) {}
}
