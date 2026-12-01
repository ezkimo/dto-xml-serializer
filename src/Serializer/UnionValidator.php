<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use BackedEnum;
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Xsd\UnionType;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

/**
 * Ermittelt Xsd\UnionType Deklarationen und prüft Werte gegen die geordneten
 * Mitgliedstypen. Der erste passende Mitgliedstyp bestimmt den Werttyp.
 */
trait UnionValidator
{
    use BuiltinTypeValidator;

    /**
     * Liefert die effektive UnionType Deklaration. Eine Deklaration auf der
     * Eigenschaft überschreibt die Deklaration der Klasse.
     *
     * @param null|class-string $className
     */
    protected function getUnionType(?string $className = null, ?ReflectionProperty $property = null): ?UnionType
    {
        if ($property !== null) {
            $attribute = $property->getAttributes(UnionType::class)[0] ?? null;
            if ($attribute !== null) {
                return $attribute->newInstance();
            }
        }

        if ($className !== null) {
            $reflector = new ReflectionClass($className);

            do {
                $attribute = $reflector->getAttributes(UnionType::class)[0] ?? null;
                if ($attribute !== null) {
                    return $attribute->newInstance();
                }
            } while ($reflector = $reflector->getParentClass());
        }

        return null;
    }

    /**
     * Liefert die validierten Mitgliedstypen in Deklarationsreihenfolge.
     *
     * @return list<string>
     */
    protected function getUnionMemberTypes(UnionType $unionType): array
    {
        if ($unionType->memberTypes === []) {
            throw new RuntimeException('Union type requires at least one member type.');
        }

        $members = [];

        foreach ($unionType->memberTypes as $member) {
            if ($member instanceof BackedEnum) {
                $member = $member::class;
            }

            if (is_string($member) === false || $member === '') {
                throw new RuntimeException('Union member types must be non-empty strings or enum cases.');
            }

            $members[] = $this->resolveUnionMemberType($member);
        }

        return $members;
    }

    /**
     * Prüft, ob ein Mitgliedstyp aufgelöst werden kann, und liefert seinen
     * normalisierten Namen.
     */
    protected function resolveUnionMemberType(string $member): string
    {
        if ($this->isBuiltinType($member)) {
            $this->assertSupportedBuiltinType($member);

            return $this->normalizeBuiltinType($member);
        }

        if (enum_exists($member)) {
            return $member;
        }

        if (class_exists($member) === false) {
            throw new RuntimeException(sprintf('Unknown union member type "%s".', $member));
        }

        if (is_a($member, ValueableInterface::class, true) === false) {
            throw new RuntimeException(sprintf(
                'Union member type "%s" must implement %s or be a built-in XSD type.',
                $member,
                ValueableInterface::class,
            ));
        }

        return $member;
    }

    /**
     * Ermittelt den ersten passenden Mitgliedstyp und liefert Typ und Wert.
     *
     * @return array{type: string, value: mixed}
     */
    protected function matchUnionValue(UnionType $unionType, mixed $value): array
    {
        $members = $this->getUnionMemberTypes($unionType);

        foreach ($members as $member) {
            try {
                return [
                    'type' => $member,
                    'value' => $this->validateUnionMemberValue($member, $value),
                ];
            } catch (RuntimeException) {
                continue;
            }
        }

        throw new RuntimeException(sprintf(
            'Value %s does not match any member type of union (%s).',
            $this->quoteUnionValue($value),
            implode(', ', $members),
        ));
    }

    /**
     * Prüft einen Wert gegen einen einzelnen Mitgliedstyp.
     */
    protected function validateUnionMemberValue(string $member, mixed $value): mixed
    {
        if ($value instanceof ValueableInterface) {
            $value = $value->getValue();
        } elseif ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($this->isBuiltinType($member)) {
            return $this->convertBuiltinTypeValue($member, $value);
        }

        if (enum_exists($member)) {
            /** @var class-string<BackedEnum> $member */
            return $this->matchEnumValue($member, $value);
        }

        $value = $this->normalizeWhitespace($value, $member, null);

        $this->assertEnumerationValue($member, $value);
        $this->assertPatternValues($member, $value);
        $this->assertStringLength($member, $value);
        $this->assertDecimalConstraints($member, $value, null);

        return $value;
    }

    /**
     * Serialisiert den ersten passenden Wert in die XSD lexikalische Form.
     */
    protected function formatUnionForXml(UnionType $unionType, mixed $value): string
    {
        $match = $this->matchUnionValue($unionType, $value);

        return $this->formatSimpleTypeValue(
            $match['value'],
            $this->getSimpleTypeBase($match['type']),
        );
    }

    private function quoteUnionValue(mixed $value): string
    {
        if (is_scalar($value) || $value instanceof \Stringable) {
            return "'" . strval($value) . "'";
        }

        return "'" . get_debug_type($value) . "'";
    }
}
