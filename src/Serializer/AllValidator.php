<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use MMNewmedia\Xsd\All;
use MMNewmedia\Xsd\Element;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use SplObjectStorage;

use function count;
use function in_array;
use function is_array;
use function sprintf;

/**
 * Ermittelt Xsd\All Deklarationen und prüft die Vorkommen der Mitglieder.
 *
 * In XSD 1.0 erlaubt xs:all für die Gruppe und für jedes Mitglied nur die
 * Vorkommen 0 oder 1. Größere Werte werden in dieser ersten Iteration bewusst
 * abgelehnt.
 */
trait AllValidator
{
    /**
     * Liefert das #[All] Attribut der Klasse oder einer Elternklasse.
     */
    protected function getAllAttribute(ReflectionClass $reflector): ?All
    {
        do {
            $attribute = $reflector->getAttributes(All::class)[0] ?? null;
            if ($attribute !== null) {
                return $attribute->newInstance();
            }
        } while ($reflector = $reflector->getParentClass());

        return null;
    }

    /**
     * Prüft, ob die Klasse als xs:all deklariert ist.
     */
    protected function isAllClass(ReflectionClass $reflector): bool
    {
        return $this->getAllAttribute($reflector) !== null;
    }

    /**
     * Liefert alle #[Element] Eigenschaften einer xs:all Klasse in Deklarationsreihenfolge.
     *
     * @return list<ReflectionProperty>
     */
    protected function getAllProperties(ReflectionClass $reflector): array
    {
        $properties = [];
        $seen = [];

        foreach ($reflector->getProperties() as $property) {
            if (isset($seen[$property->getName()])) {
                continue;
            }
            $seen[$property->getName()] = true;

            if ($property->getAttributes(Element::class) === []) {
                continue;
            }

            $properties[] = $property;
        }

        return $properties;
    }

    /**
     * Wirft eine RuntimeException, sofern die xs:all Gruppe oder eines ihrer
     * Mitglieder die deklarierten Vorkommen verletzt.
     */
    protected function assertAllGroups(object $dto): void
    {
        $reflector = new ReflectionClass($dto);
        $all = $this->getAllAttribute($reflector);

        if ($all === null) {
            return;
        }

        $className = $reflector->getName();
        $groupMin = $all->minOccurs ?? 1;
        $groupMax = $all->maxOccurs ?? 1;

        if (
            in_array($groupMin, [0, 1], true) === false
            || in_array($groupMax, [0, 1], true) === false
            || $groupMin > $groupMax
        ) {
            throw new RuntimeException(sprintf(
                'Invalid #[All] declaration on class "%s": minOccurs %d and maxOccurs %d must each be 0 or 1 with minOccurs <= maxOccurs.',
                $className,
                $groupMin,
                $groupMax,
            ));
        }

        $members = [];
        $groupPresent = false;

        foreach ($this->getAllProperties($reflector) as $property) {
            $element = $property->getAttributes(Element::class)[0]->newInstance();
            $memberMin = $element->minOccurs ?? 1;
            $memberMax = $element->maxOccurs ?? 1;

            if (
                in_array($memberMin, [0, 1], true) === false
                || in_array($memberMax, [0, 1], true) === false
                || $memberMin > $memberMax
            ) {
                throw new RuntimeException(sprintf(
                    'Invalid #[Element] declaration "%s" in #[All] class "%s": minOccurs %d and maxOccurs %d must each be 0 or 1 with minOccurs <= maxOccurs.',
                    $property->getName(),
                    $className,
                    $memberMin,
                    $memberMax,
                ));
            }

            $name = $element->name ?? $property->getName();
            $occurrences = $this->countAllMemberOccurrences($property->getValue($dto));

            if ($occurrences > 0) {
                $groupPresent = true;
            }

            $members[] = [
                'name' => $name,
                'min' => $memberMin,
                'max' => $memberMax,
                'occurrences' => $occurrences,
            ];
        }

        if ($groupMax === 0 && $groupPresent === true) {
            throw new RuntimeException(sprintf(
                'Invalid #[All] group in class "%s": the group does not allow members.',
                $className,
            ));
        }

        // A group with minOccurs="0" may be absent completely. As soon as one
        // member is present, the required members of the group must be present.
        if ($groupMin === 1 || $groupPresent === true) {
            foreach ($members as $member) {
                if ($member['min'] === 1 && $member['occurrences'] === 0) {
                    throw new RuntimeException(sprintf(
                        '#[All] member "%s" in class "%s" is required but missing.',
                        $member['name'],
                        $className,
                    ));
                }
            }
        }

        foreach ($members as $member) {
            if ($member['occurrences'] === 0) {
                continue;
            }

            if ($member['max'] === 0) {
                throw new RuntimeException(sprintf(
                    '#[All] member "%s" in class "%s" is not allowed.',
                    $member['name'],
                    $className,
                ));
            }

            if ($member['occurrences'] > 1) {
                throw new RuntimeException(sprintf(
                    '#[All] member "%s" in class "%s" allows at most one value, got %d.',
                    $member['name'],
                    $className,
                    $member['occurrences'],
                ));
            }
        }
    }

    /**
     * Ermittelt die Anzahl der Vorkommen eines xs:all Mitglieds.
     */
    private function countAllMemberOccurrences(mixed $value): int
    {
        if ($value === null) {
            return 0;
        }

        if ($value instanceof SplObjectStorage) {
            return $value->count();
        }

        if (is_array($value)) {
            return count($value);
        }

        return 1;
    }
}
