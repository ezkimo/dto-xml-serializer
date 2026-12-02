<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Xsd;

use Attribute;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Xsd\Element;
use MMNewmedia\Xsd\RootElement;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class RootElementTest extends TestCase
{
    public function testSubstitutionGroupDefaultsToNull(): void
    {
        self::assertNull((new RootElement())->substitutionGroup);
    }

    public function testSubstitutionGroupAcceptsString(): void
    {
        $root = new RootElement(name: 'CreditNote', substitutionGroup: 'Invoice');

        self::assertSame('Invoice', $root->substitutionGroup);
    }

    public function testSubstitutionGroupAcceptsBackedEnum(): void
    {
        $root = new RootElement(name: 'DebitNote', substitutionGroup: Namespaces::INV);

        self::assertSame(Namespaces::INV->value, $root->substitutionGroup);
    }

    public function testInheritedElementPropertiesStillWork(): void
    {
        $root = new RootElement(
            abstract: true,
            block: 'extension',
            default: 'default-value',
            final: 'restriction',
            fixed: 'fixed-value',
            id: 'root-id',
            maxOccurs: 1,
            minOccurs: 0,
            namespace: Namespaces::INV,
            name: 'Invoice',
            nillable: true,
            ref: 'InvoiceRef',
            type: 'InvoiceType',
            substitutionGroup: 'HeadInvoice',
        );

        self::assertTrue($root->abstract);
        self::assertSame('extension', $root->block);
        self::assertSame('default-value', $root->default);
        self::assertSame('restriction', $root->final);
        self::assertSame('fixed-value', $root->fixed);
        self::assertSame('root-id', $root->id);
        self::assertSame(1, $root->maxOccurs);
        self::assertSame(0, $root->minOccurs);
        self::assertSame(Namespaces::INV, $root->namespace);
        self::assertSame('Invoice', $root->name);
        self::assertTrue($root->nillable);
        self::assertSame('InvoiceRef', $root->ref);
        self::assertSame('InvoiceType', $root->type);
        self::assertSame('HeadInvoice', $root->substitutionGroup);
    }

    public function testSubstitutionGroupIsOnlyAvailableOnRootElement(): void
    {
        self::assertFalse((new ReflectionClass(Element::class))->hasProperty('substitutionGroup'));
        self::assertTrue((new ReflectionClass(RootElement::class))->hasProperty('substitutionGroup'));
    }

    public function testAttributeIsNotRepeatable(): void
    {
        $attribute = (new ReflectionClass(RootElement::class))->getAttributes(Attribute::class)[0] ?? null;

        self::assertNotNull($attribute);
        self::assertSame(Attribute::TARGET_CLASS, $attribute->newInstance()->flags);
        self::assertSame(0, $attribute->newInstance()->flags & Attribute::IS_REPEATABLE);
    }
}
