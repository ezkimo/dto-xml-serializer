<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\TestAmountAssertion;
use MMNewmedia\Tests\Fixtures\TestCurrencyAssertion;
use MMNewmedia\Xsd\Assertion;
use MMNewmedia\Xsd\AssertionInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;

use function is_a;

final class AssertionTest extends TestCase
{
    public function testConstructorAssignsAllProperties(): void
    {
        $assertion = new Assertion(
            assertion: TestAmountAssertion::class,
            message: 'amount check failed',
            id: 'amount-assertion',
        );

        self::assertSame(TestAmountAssertion::class, $assertion->assertion);
        self::assertSame('amount check failed', $assertion->message);
        self::assertSame('amount-assertion', $assertion->id);
    }

    public function testMessageAndIdDefaultToNull(): void
    {
        $assertion = new Assertion(assertion: TestAmountAssertion::class);

        self::assertNull($assertion->message);
        self::assertNull($assertion->id);
    }

    public function testAttributeTargetsClassesAndIsRepeatable(): void
    {
        $attribute = (new ReflectionClass(Assertion::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(
            Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE,
            $attribute->newInstance()->flags,
        );
    }

    public function testIsUsableMultipleTimesOnClass(): void
    {
        $object = new #[Assertion(TestAmountAssertion::class)] #[Assertion(TestCurrencyAssertion::class)] class {
        };

        $attributes = (new ReflectionObject($object))->getAttributes(Assertion::class);

        self::assertCount(2, $attributes);
        self::assertSame(TestAmountAssertion::class, $attributes[0]->newInstance()->assertion);
        self::assertSame(TestCurrencyAssertion::class, $attributes[1]->newInstance()->assertion);
    }

    public function testAssertionInterfaceDeclaresStaticCheckMethod(): void
    {
        $method = (new ReflectionClass(AssertionInterface::class))->getMethod('check');

        self::assertTrue($method->isStatic());
        self::assertTrue($method->isPublic());
        self::assertSame('bool', (string) $method->getReturnType());
        self::assertCount(1, $method->getParameters());
    }

    public function testFixtureImplementationsSatisfyTheInterface(): void
    {
        self::assertTrue(is_a(TestAmountAssertion::class, AssertionInterface::class, true));
        self::assertTrue(is_a(TestCurrencyAssertion::class, AssertionInterface::class, true));
    }
}
