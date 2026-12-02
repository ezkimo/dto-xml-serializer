<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AssertionNestedType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionNested')]
final readonly class TestAssertionNestedType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::INV, name: 'Invoice', type: TestAssertionInvoice::class)]
        #[Xsd\Sequence(position: 1)]
        public TestAssertionInvoice $invoice,
    ) {}
}
