<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use MMNewmedia\Xsd\Assertion;
use MMNewmedia\Xsd\AssertionInterface;
use ReflectionClass;
use RuntimeException;

use function array_reverse;
use function class_exists;
use function is_a;
use function sprintf;

/**
 * Sammelt #[Assertion] Deklarationen aus der gesamten Klassenhierarchie und
 * prüft die deklarierten Cross-Field-Bedingungen.
 *
 * Assertions werden als öffentliche statische check() Methoden aufgerufen.
 * Elternklassen werden vor Kindklassen geprüft, innerhalb einer Klasse gilt
 * die Deklarationsreihenfolge. Die Prüfung stoppt bei der ersten verletzten
 * Assertion.
 */
trait AssertionValidator
{
    /**
     * Wirft eine RuntimeException, sofern eine #[Assertion] fehlschlägt oder
     * ungültig deklariert ist.
     */
    protected function assertAssertions(object $dto): void
    {
        $dtoReflector = new ReflectionClass($dto);

        foreach ($this->getAssertions($dto) as $assertion) {
            $assertionClass = $assertion->assertion;

            if (class_exists($assertionClass) === false) {
                throw new RuntimeException(sprintf(
                    'Assertion class "%s" declared on "%s" does not exist.',
                    $assertionClass,
                    $dtoReflector->getName(),
                ));
            }

            $reflector = new ReflectionClass($assertionClass);

            if ($reflector->hasMethod('check') === false) {
                throw new RuntimeException(sprintf(
                    'Assertion class "%s" declared on "%s" must provide a public static check() method.',
                    $assertionClass,
                    $dtoReflector->getName(),
                ));
            }

            $method = $reflector->getMethod('check');
            if ($method->isPublic() === false || $method->isStatic() === false || $method->isAbstract() === true) {
                throw new RuntimeException(sprintf(
                    'Assertion class "%s" declared on "%s" must provide a public static check() method.',
                    $assertionClass,
                    $dtoReflector->getName(),
                ));
            }

            if (is_a($assertionClass, AssertionInterface::class, true) === false) {
                throw new RuntimeException(sprintf(
                    'Assertion class "%s" declared on "%s" must implement %s.',
                    $assertionClass,
                    $dtoReflector->getName(),
                    AssertionInterface::class,
                ));
            }

            if ($assertionClass::check($dto) === false) {
                throw new RuntimeException($assertion->message ?? sprintf(
                    'Assertion %s failed for %s.',
                    $reflector->getShortName(),
                    $dtoReflector->getShortName(),
                ));
            }
        }
    }

    /**
     * Liefert alle Assertions von der Wurzelklasse bis zur Laufzeitklasse in
     * Deklarationsreihenfolge.
     *
     * @return list<Assertion>
     */
    protected function getAssertions(object $dto): array
    {
        $chain = [];
        $reflector = new ReflectionClass($dto);

        do {
            $chain[] = $reflector;
        } while ($reflector = $reflector->getParentClass());

        $assertions = [];

        foreach (array_reverse($chain) as $class) {
            foreach ($class->getAttributes(Assertion::class) as $attribute) {
                $assertions[] = $attribute->newInstance();
            }
        }

        return $assertions;
    }
}
