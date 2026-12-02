<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

/** @psalm-suppress InvalidArgument Intentionally invalid for the assertion validator test. */
#[Xsd\ComplexType(name: 'AssertionInvalidClassType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
#[Xsd\RootElement(namespace: Namespaces::INV, name: 'TestAssertionInvalidClass')]
#[Xsd\Assertion(TestNotAnAssertion::class)]
final readonly class TestAssertionInvalidClassType
{
}
