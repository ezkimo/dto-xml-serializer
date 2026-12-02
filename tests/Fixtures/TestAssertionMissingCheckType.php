<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

/** @psalm-suppress InvalidArgument Intentionally invalid for the assertion validator test. */
#[Xsd\ComplexType(name: 'AssertionMissingCheckType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionMissingCheck')]
#[Xsd\Assertion(TestMissingCheckAssertion::class)]
final readonly class TestAssertionMissingCheckType
{
}
