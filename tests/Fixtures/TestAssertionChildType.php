<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AssertionChildType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionChild')]
#[Xsd\Assertion(TestChildAssertion::class, message: 'child assertion failed.')]
final readonly class TestAssertionChildType extends TestAssertionParentType
{
    public function __construct(
        bool $parentValid,
        #[Xsd\Element(namespace: Namespaces::INV, name: 'ChildValid', type: 'xsd:boolean')]
        #[Xsd\Sequence(position: 2)]
        public bool $childValid,
    ) {
        parent::__construct($parentValid);
    }
}
