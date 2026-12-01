<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use BackedEnum;
use MMNewmedia\Xsd\FractionDigits;
use MMNewmedia\Xsd\MaxExclusive;
use MMNewmedia\Xsd\MaxInclusive;
use MMNewmedia\Xsd\MinExclusive;
use MMNewmedia\Xsd\MinInclusive;
use MMNewmedia\Xsd\TotalDigits;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

/**
 * Ermittelt Xsd\FractionDigits/Xsd\MaxExclusive/Xsd\MaxInclusive/Xsd\MinExclusive/Xsd\MinInclusive/Xsd\TotalDigits
 * Deklarationen und prüft Werte gegen die deklarierten Dezimalbeschränkungen.
 *
 * Die Traits werden von den Serializern verwendet, um simple Content Werte vor dem
 * Serialisieren bzw. nach dem Deserialisieren gegen die Dezimalbeschränkungen zu validieren.
 *
 * @psalm-type DecimalParts = array{sign: int, digits: string, scale: int}
 * @psalm-type DecimalBound = array{literal: string, decimal: DecimalParts}
 */
trait DecimalValidator
{
    /**
     * Liefert die effektiven Dezimalbeschränkungen im Vererbungsbaum der übergebenen Klasse.
     *
     * Mehrere Restriction-Stufen werden wie in XSD als Schnittmenge behandelt:
     * die kleinste fractionDigits, die kleinste maxExclusive, die kleinste maxInclusive,
     * die größte minExclusive, die größte minInclusive und die kleinste totalDigits gewinnen.
     *
     * Ist zusätzlich eine Eigenschaft übergeben, überschreiben deren Deklarationen die
     * gleichnamigen Facetten der Klasse.
     *
     * @param null|class-string $className
     * @return array{
     *     fractionDigits: null|int,
     *     totalDigits: null|int,
     *     maxExclusive: null|DecimalBound,
     *     maxInclusive: null|DecimalBound,
     *     minExclusive: null|DecimalBound,
     *     minInclusive: null|DecimalBound,
     * }
     */
    protected function getDecimalFacets(?string $className = null, ?ReflectionProperty $property = null): array
    {
        $fractionDigits = null;
        $totalDigits = null;
        $maxExclusive = null;
        $maxInclusive = null;
        $minExclusive = null;
        $minInclusive = null;

        if ($className !== null) {
            $reflector = new ReflectionClass($className);

            do {
                $attribute = $reflector->getAttributes(FractionDigits::class)[0] ?? null;
                if ($attribute !== null) {
                    $value = $attribute->newInstance()->value;
                    $fractionDigits = $fractionDigits === null ? $value : min($fractionDigits, $value);
                }

                $attribute = $reflector->getAttributes(MaxExclusive::class)[0] ?? null;
                if ($attribute !== null) {
                    $bound = $this->createDecimalBound($attribute->newInstance()->value, 'maxExclusive');

                    if ($maxExclusive === null || $this->compareDecimals($bound['decimal'], $maxExclusive['decimal']) < 0) {
                        $maxExclusive = $bound;
                    }
                }

                $attribute = $reflector->getAttributes(MaxInclusive::class)[0] ?? null;
                if ($attribute !== null) {
                    $bound = $this->createDecimalBound($attribute->newInstance()->value, 'maxInclusive');

                    if ($maxInclusive === null || $this->compareDecimals($bound['decimal'], $maxInclusive['decimal']) < 0) {
                        $maxInclusive = $bound;
                    }
                }

                $attribute = $reflector->getAttributes(MinExclusive::class)[0] ?? null;
                if ($attribute !== null) {
                    $bound = $this->createDecimalBound($attribute->newInstance()->value, 'minExclusive');

                    if ($minExclusive === null || $this->compareDecimals($bound['decimal'], $minExclusive['decimal']) > 0) {
                        $minExclusive = $bound;
                    }
                }

                $attribute = $reflector->getAttributes(MinInclusive::class)[0] ?? null;
                if ($attribute !== null) {
                    $bound = $this->createDecimalBound($attribute->newInstance()->value, 'minInclusive');

                    if ($minInclusive === null || $this->compareDecimals($bound['decimal'], $minInclusive['decimal']) > 0) {
                        $minInclusive = $bound;
                    }
                }

                $attribute = $reflector->getAttributes(TotalDigits::class)[0] ?? null;
                if ($attribute !== null) {
                    $value = $attribute->newInstance()->value;
                    $totalDigits = $totalDigits === null ? $value : min($totalDigits, $value);
                }
            } while ($reflector = $reflector->getParentClass());
        }

        if ($property !== null) {
            $attribute = $property->getAttributes(FractionDigits::class)[0] ?? null;
            if ($attribute !== null) {
                $fractionDigits = $attribute->newInstance()->value;
            }

            $attribute = $property->getAttributes(MaxExclusive::class)[0] ?? null;
            if ($attribute !== null) {
                $maxExclusive = $this->createDecimalBound($attribute->newInstance()->value, 'maxExclusive');
            }

            $attribute = $property->getAttributes(MaxInclusive::class)[0] ?? null;
            if ($attribute !== null) {
                $maxInclusive = $this->createDecimalBound($attribute->newInstance()->value, 'maxInclusive');
            }

            $attribute = $property->getAttributes(MinExclusive::class)[0] ?? null;
            if ($attribute !== null) {
                $minExclusive = $this->createDecimalBound($attribute->newInstance()->value, 'minExclusive');
            }

            $attribute = $property->getAttributes(MinInclusive::class)[0] ?? null;
            if ($attribute !== null) {
                $minInclusive = $this->createDecimalBound($attribute->newInstance()->value, 'minInclusive');
            }

            $attribute = $property->getAttributes(TotalDigits::class)[0] ?? null;
            if ($attribute !== null) {
                $totalDigits = $attribute->newInstance()->value;
            }
        }

        return [
            'fractionDigits' => $fractionDigits,
            'totalDigits' => $totalDigits,
            'maxExclusive' => $maxExclusive,
            'maxInclusive' => $maxInclusive,
            'minExclusive' => $minExclusive,
            'minInclusive' => $minInclusive,
        ];
    }

    /**
     * Wirft eine RuntimeException, sofern die übergebene Klasse oder Eigenschaft
     * Dezimalbeschränkungen deklariert und der Wert gegen eine dieser Beschränkungen verstößt.
     * Werte, die keine Skalare oder BackedEnum Instanzen sind (z.B. DateTimeInterface), werden übersprungen.
     *
     * @param null|class-string $className
     */
    protected function assertDecimalConstraints(?string $className, mixed $value, ?ReflectionProperty $property = null): void
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if (is_int($value) === false && is_float($value) === false && is_string($value) === false) {
            return;
        }

        $facets = $this->getDecimalFacets($className, $property);

        if (
            $facets['fractionDigits'] === null
            && $facets['totalDigits'] === null
            && $facets['maxExclusive'] === null
            && $facets['maxInclusive'] === null
            && $facets['minExclusive'] === null
            && $facets['minInclusive'] === null
        ) {
            return;
        }

        $decimal = $this->normalizeDecimal($value);

        if ($decimal === null) {
            throw new RuntimeException(sprintf(
                'Value %s is not a valid decimal.',
                $this->quoteDecimalValue($value)
            ));
        }

        $fractionDigits = $facets['fractionDigits'];

        if ($fractionDigits !== null) {
            $actual = $this->countFractionDigits($decimal);

            if ($actual > $fractionDigits) {
                throw new RuntimeException(sprintf(
                    'Value %s has more than %d fraction digits (%d).',
                    $this->quoteDecimalValue($value),
                    $fractionDigits,
                    $actual
                ));
            }
        }

        $totalDigits = $facets['totalDigits'];

        if ($totalDigits !== null) {
            $actual = strlen($decimal['digits']);

            if ($actual > $totalDigits) {
                throw new RuntimeException(sprintf(
                    'Value %s has more than %d total digits (%d).',
                    $this->quoteDecimalValue($value),
                    $totalDigits,
                    $actual
                ));
            }
        }

        $maxExclusive = $facets['maxExclusive'];

        if ($maxExclusive !== null && $this->compareDecimals($decimal, $maxExclusive['decimal']) >= 0) {
            throw new RuntimeException(sprintf(
                'Value %s is not less than maxExclusive %s.',
                $this->quoteDecimalValue($value),
                $maxExclusive['literal']
            ));
        }

        $maxInclusive = $facets['maxInclusive'];

        if ($maxInclusive !== null && $this->compareDecimals($decimal, $maxInclusive['decimal']) > 0) {
            throw new RuntimeException(sprintf(
                'Value %s is greater than maxInclusive %s.',
                $this->quoteDecimalValue($value),
                $maxInclusive['literal']
            ));
        }

        $minExclusive = $facets['minExclusive'];

        if ($minExclusive !== null && $this->compareDecimals($decimal, $minExclusive['decimal']) <= 0) {
            throw new RuntimeException(sprintf(
                'Value %s is not greater than minExclusive %s.',
                $this->quoteDecimalValue($value),
                $minExclusive['literal']
            ));
        }

        $minInclusive = $facets['minInclusive'];

        if ($minInclusive !== null && $this->compareDecimals($decimal, $minInclusive['decimal']) < 0) {
            throw new RuntimeException(sprintf(
                'Value %s is less than minInclusive %s.',
                $this->quoteDecimalValue($value),
                $minInclusive['literal']
            ));
        }
    }

    /**
     * Normalisiert einen Dezimalwert zu Vorzeichen, signifikanten Ziffern und Skala.
     *
     * Der Wert wird als digits * 10^-scale dargestellt. Führende Nullen der Ziffern
     * sowie Nullen am Ende des Bruchteils werden entfernt; dadurch entspricht die
     * Anzahl der Bruchstellen der XSD-Semantik von fractionDigits.
     *
     * @return null|DecimalParts
     */
    private function normalizeDecimal(int|float|string $value): ?array
    {
        if (is_float($value) && is_finite($value) === false) {
            return null;
        }

        $literal = is_string($value) ? trim($value) : strval($value);

        if (preg_match('/^([+-]?)(?=\d|\.\d)(\d*)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/', $literal, $matches) !== 1) {
            return null;
        }

        $exponent = 0;
        $exponentLiteral = $matches[4] ?? '';

        if ($exponentLiteral !== '') {
            $exponentDigits = ltrim($exponentLiteral, '+-');

            if (strlen(ltrim($exponentDigits, '0')) > 9) {
                return null;
            }

            $exponent = (int) $exponentLiteral;
        }

        $integer = $matches[2] ?? '';
        $fraction = $matches[3] ?? '';
        $digits = ltrim($integer . $fraction, '0');
        $scale = strlen($fraction) - $exponent;

        if ($digits === '') {
            return ['sign' => 0, 'digits' => '0', 'scale' => 0];
        }

        $trailingZeros = strlen($digits) - strlen(rtrim($digits, '0'));
        $digits = rtrim($digits, '0');
        $scale -= $trailingZeros;

        return [
            'sign' => ($matches[1] ?? '') === '-' ? -1 : 1,
            'digits' => $digits,
            'scale' => $scale,
        ];
    }

    /**
     * Vergleicht zwei normalisierte Dezimalwerte ohne Gleitkomma-Arithmetik.
     *
     * @param DecimalParts $a
     * @param DecimalParts $b
     */
    private function compareDecimals(array $a, array $b): int
    {
        if ($a['sign'] !== $b['sign']) {
            return $a['sign'] <=> $b['sign'];
        }

        if ($a['sign'] === 0) {
            return 0;
        }

        $lengthComparison = (strlen($a['digits']) - $a['scale']) <=> (strlen($b['digits']) - $b['scale']);

        if ($lengthComparison !== 0) {
            return $a['sign'] === 1 ? $lengthComparison : -$lengthComparison;
        }

        $length = max(strlen($a['digits']), strlen($b['digits']));
        $comparison = strcmp(
            str_pad($a['digits'], $length, '0'),
            str_pad($b['digits'], $length, '0')
        ) <=> 0;

        return $a['sign'] === 1 ? $comparison : -$comparison;
    }

    /**
     * Liefert die Anzahl der Bruchstellen nach dem Entfernen nachgestellter Nullen.
     *
     * @param DecimalParts $decimal
     */
    private function countFractionDigits(array $decimal): int
    {
        return max(0, $decimal['scale']);
    }

    /**
     * @return DecimalBound
     */
    private function createDecimalBound(int|float|string $value, string $facet): array
    {
        $decimal = $this->normalizeDecimal($value);

        if ($decimal === null) {
            throw new RuntimeException(sprintf(
                'Invalid decimal value %s for %s.',
                $this->quoteDecimalValue($value),
                $facet
            ));
        }

        return [
            'literal' => $this->formatDecimalLiteral($value),
            'decimal' => $decimal,
        ];
    }

    private function formatDecimalLiteral(int|float|string $value): string
    {
        return is_string($value) ? $value : strval($value);
    }

    /**
     * Setzt den übergebenen Wert in einfache Anführungszeichen.
     */
    private function quoteDecimalValue(int|float|string $value): string
    {
        return "'" . $this->formatDecimalLiteral($value) . "'";
    }
}
