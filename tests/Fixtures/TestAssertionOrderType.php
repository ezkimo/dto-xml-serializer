<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AssertionOrderType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionOrder')]
#[Xsd\Assertion(TestAlwaysFailingAssertion::class, message: 'first assertion failed.')]
#[Xsd\Assertion(TestAlwaysFailingAssertion::class, message: 'second assertion failed.')]
final readonly class TestAssertionOrderType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::INV, name: 'Value', type: 'xsd:string')]
        #[Xsd\Sequence(position: 1)]
        public string $value = '',
    ) {}
}
