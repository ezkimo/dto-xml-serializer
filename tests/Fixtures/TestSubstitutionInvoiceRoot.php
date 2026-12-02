<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\RootElement(namespace: Namespaces::INV, name: 'Invoice', abstract: true)]
final readonly class TestSubstitutionInvoiceRoot
{
}
