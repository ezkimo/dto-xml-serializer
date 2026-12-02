<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AssertionParentType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\Assertion(TestParentAssertion::class, message: 'parent assertion failed.')]
readonly class TestAssertionParentType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::INV, name: 'ParentValid', type: 'xsd:boolean')]
        #[Xsd\Sequence(position: 1)]
        public bool $parentValid,
    ) {}
}
