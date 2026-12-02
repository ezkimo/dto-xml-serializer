<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Fixtures;

use MMNewmedia\Xsd;

#[Xsd\RootElement(namespace: Namespaces::INV, name: 'CreditNote', substitutionGroup: 'Invoice')]
final readonly class TestSubstitutionCreditNoteRoot
{
}
