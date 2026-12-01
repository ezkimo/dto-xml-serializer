<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use MMNewmedia\Xsd\Extension;
use MMNewmedia\Xsd\Restriction;
use ReflectionClass;
use RuntimeException;
use Stringable;

/**
 * Prüft und konvertiert eingebaute XSD Typen, die in `xs:list` und `xs:union`
 * Deklarationen verwendet werden.
 *
 * Die Konvertierung liefert für die JSON Repräsentation den passenden PHP Typ
 * (z.B. `int` für `xsd:int`) und für XML die XSD lexikalische Form.
 */
trait BuiltinTypeValidator
{
    /**
     * Liefert die eingebauten XSD Typen, deren lexikalischer Raum geprüft werden kann.
     *
     * @return list<string>
     */
    protected function getSupportedBuiltinTypes(): array
    {
        return [
            'xsd:string',
            'xsd:boolean',
            'xsd:decimal',
            'xsd:float',
            'xsd:double',
            'xsd:date',
            'xsd:dateTime',
            'xsd:int',
            'xsd:integer',
            'xsd:long',
            'xsd:short',
            'xsd:byte',
            'xsd:nonNegativeInteger',
            'xsd:positiveInteger',
            'xsd:nonPositiveInteger',
            'xsd:negativeInteger',
            'xsd:unsignedLong',
            'xsd:unsignedInt',
            'xsd:unsignedShort',
            'xsd:unsignedByte',
        ];
    }

    /**
     * Prüft, ob der übergebene Typname ein eingebauter XSD Typ ist.
     */
    protected function isBuiltinType(string $type): bool
    {
        return str_starts_with($type, 'xsd:') || str_starts_with($type, 'xs:');
    }

    /**
     * Normalisiert das Präfix `xs:` zu `xsd:`.
     */
    protected function normalizeBuiltinType(string $type): string
    {
        if (str_starts_with($type, 'xs:')) {
            return 'xsd:' . substr($type, 3);
        }

        return $type;
    }

    /**
     * Wirft eine RuntimeException, sofern der eingebaute XSD Typ nicht unterstützt wird.
     */
    protected function assertSupportedBuiltinType(string $type): void
    {
        $normalized = $this->normalizeBuiltinType($type);

        if (in_array($normalized, $this->getSupportedBuiltinTypes(), true) === false) {
            throw new RuntimeException(sprintf('Unsupported built-in XSD type "%s".', $type));
        }
    }

    /**
     * Prüft einen Wert gegen den lexikalischen Raum eines eingebauten XSD Typs
     * und liefert die konvertierte Repräsentation.
     */
    protected function convertBuiltinTypeValue(string $type, mixed $value): mixed
    {
        $normalized = $this->normalizeBuiltinType($type);
        $this->assertSupportedBuiltinType($normalized);

        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        return match ($normalized) {
            'xsd:string' => $this->convertBuiltinString($value),
            'xsd:boolean' => $this->convertBuiltinBoolean($value),
            'xsd:decimal' => $this->convertBuiltinDecimal($value),
            'xsd:float', 'xsd:double' => $this->convertBuiltinFloat($value),
            'xsd:date', 'xsd:dateTime' => $this->convertBuiltinDate($normalized, $value),
            default => $this->convertBuiltinInteger($normalized, $value),
        };
    }

    /**
     * Liefert den XSD Basistyp einer DTO Klasse oder eines eingebauten Typs.
     */
    protected function getSimpleTypeBase(string $type): ?string
    {
        if ($this->isBuiltinType($type)) {
            return $this->normalizeBuiltinType($type);
        }

        if (class_exists($type) === false) {
            return null;
        }

        $reflector = new ReflectionClass($type);

        do {
            $restriction = $reflector->getAttributes(Restriction::class)[0] ?? null;
            if ($restriction !== null) {
                $base = $restriction->newInstance()->base;
                if ($base !== null) {
                    return $this->normalizeBuiltinType($base);
                }
            }

            $extension = $reflector->getAttributes(Extension::class)[0] ?? null;
            if ($extension !== null) {
                return $this->normalizeBuiltinType($extension->newInstance()->getBase());
            }
        } while ($reflector = $reflector->getParentClass());

        return null;
    }

    /**
     * Formatiert einen Wert in seine XSD lexikalische Form.
     */
    protected function formatSimpleTypeValue(mixed $value, ?string $type = null): string
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return match ($type) {
                'xsd:dateTime' => $value->format('Y-m-d\TH:i:sP'),
                default => $value->format('Y-m-d'),
            };
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return '';
        }

        return strval($value);
    }

    /**
     * Liefert den Wert einer BackedEnum Instanz oder den passenden Enum-Wert.
     *
     * @param class-string<BackedEnum> $enumClass
     */
    protected function matchEnumValue(string $enumClass, mixed $value): int|string
    {
        if ($value instanceof $enumClass) {
            return $value->value;
        }

        foreach ($enumClass::cases() as $case) {
            if (strval($case->value) === strval($value)) {
                return $case->value;
            }
        }

        throw new RuntimeException(sprintf(
            'Value %s is not part of enum %s.',
            $this->quoteSimpleValue($value),
            $enumClass,
        ));
    }

    private function convertBuiltinString(mixed $value): string
    {
        if (is_scalar($value) || $value instanceof Stringable) {
            return strval($value);
        }

        throw new RuntimeException(sprintf(
            'Value %s is not a valid xsd:string.',
            $this->quoteSimpleValue($value),
        ));
    }

    private function convertBuiltinBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === '1' || $value === 'true') {
            return true;
        }

        if ($value === 0 || $value === '0' || $value === 'false') {
            return false;
        }

        throw new RuntimeException(sprintf(
            'Value %s is not a valid xsd:boolean.',
            $this->quoteSimpleValue($value),
        ));
    }

    private function convertBuiltinDecimal(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            if (is_float($value) && is_finite($value) === false) {
                throw new RuntimeException(sprintf(
                    'Value %s is not a valid xsd:decimal.',
                    $this->quoteSimpleValue($value),
                ));
            }

            return strval($value);
        }

        if (is_string($value) && preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/', trim($value)) === 1) {
            return trim($value);
        }

        throw new RuntimeException(sprintf(
            'Value %s is not a valid xsd:decimal.',
            $this->quoteSimpleValue($value),
        ));
    }

    private function convertBuiltinFloat(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric(trim($value))) {
            return (float) trim($value);
        }

        throw new RuntimeException(sprintf(
            'Value %s is not a valid xsd:float.',
            $this->quoteSimpleValue($value),
        ));
    }

    private function convertBuiltinDate(string $type, mixed $value): DateTimeInterface
    {
        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        if (is_string($value)) {
            try {
                return new DateTimeImmutable($value);
            } catch (Exception) {
                // Fallthrough zur einheitlichen Fehlermeldung.
            }
        }

        throw new RuntimeException(sprintf(
            'Value %s is not a valid %s.',
            $this->quoteSimpleValue($value),
            $type,
        ));
    }

    private function convertBuiltinInteger(string $type, mixed $value): int
    {
        $integer = null;

        if (is_int($value)) {
            $integer = $value;
        } elseif (is_float($value) && is_finite($value) && floor($value) === $value) {
            $integer = (int) $value;
        } elseif (is_string($value) && preg_match('/^[+-]?\d+$/', trim($value)) === 1) {
            $integer = (int) trim($value);
        }

        if ($integer === null || $this->isIntegerInRange($type, $integer) === false) {
            throw new RuntimeException(sprintf(
                'Value %s is not a valid %s.',
                $this->quoteSimpleValue($value),
                $type,
            ));
        }

        return $integer;
    }

    private function isIntegerInRange(string $type, int $value): bool
    {
        return match ($type) {
            'xsd:nonNegativeInteger', 'xsd:unsignedLong', 'xsd:unsignedInt', 'xsd:unsignedShort', 'xsd:unsignedByte' => $value >= 0,
            'xsd:positiveInteger' => $value > 0,
            'xsd:nonPositiveInteger' => $value <= 0,
            'xsd:negativeInteger' => $value < 0,
            default => true,
        };
    }

    private function quoteSimpleValue(mixed $value): string
    {
        return "'" . (is_scalar($value) || $value instanceof Stringable ? strval($value) : get_debug_type($value)) . "'";
    }
}
