<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AssertionInvoiceType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionInvoice')]
#[Xsd\Assertion(TestAmountAssertion::class, message: 'netAmount must not exceed grossAmount.')]
#[Xsd\Assertion(TestCurrencyAssertion::class, message: 'currency must be EUR or USD.')]
final readonly class TestAssertionInvoice
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::INV, name: 'NetAmount', type: 'xsd:decimal')]
        #[Xsd\Sequence(position: 1)]
        public float $netAmount,

        #[Xsd\Element(namespace: Namespaces::INV, name: 'GrossAmount', type: 'xsd:decimal')]
        #[Xsd\Sequence(position: 2)]
        public float $grossAmount,

        #[Xsd\Element(namespace: Namespaces::INV, name: 'Currency', type: 'xsd:string')]
        #[Xsd\Sequence(position: 3)]
        public string $currency,
    ) {}
}
