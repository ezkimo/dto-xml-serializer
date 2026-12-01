<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use MMNewmedia\Xsd\Whitespace;
use MMNewmedia\Xsd\WhitespaceType;
use ReflectionClass;
use ReflectionProperty;

/**
 * Ermittelt Xsd\Whitespace Deklarationen und normalisiert Werte nach den XSD-Regeln.
 *
 * Die Normalisierung erfolgt vor allen anderen Validierungen, damit Pattern-,
 * Längen- und Dezimalprüfungen den tatsächlich serialisierten Wert sehen.
 */
trait WhitespaceValidator
{
    /**
     * Liefert die effektive Whitespace-Behandlung im Vererbungsbaum der übergebenen Klasse.
     *
     * Mehrere Restriction-Stufen werden wie in XSD als Schnittmenge behandelt:
     * collapse ist stärker als replace, replace ist stärker als preserve.
     *
     * Ist zusätzlich eine Eigenschaft übergeben, überschreibt deren Deklaration die
     * Whitespace-Behandlung der Klasse.
     *
     * @param null|class-string $className
     */
    protected function getWhitespace(?string $className = null, ?ReflectionProperty $property = null): ?WhitespaceType
    {
        $result = null;

        if ($className !== null) {
            $reflector = new ReflectionClass($className);

            do {
                foreach ($reflector->getAttributes(Whitespace::class) as $attribute) {
                    $candidate = $attribute->newInstance()->value;

                    if ($result === null || $this->whitespaceStrength($candidate) > $this->whitespaceStrength($result)) {
                        $result = $candidate;
                    }
                }
            } while ($reflector = $reflector->getParentClass());
        }

        if ($property !== null) {
            $attribute = $property->getAttributes(Whitespace::class)[0] ?? null;
            if ($attribute !== null) {
                $result = $attribute->newInstance()->value;
            }
        }

        return $result;
    }

    /**
     * Normalisiert einen String-Wert gemäß der deklarierten Whitespace-Behandlung.
     * Nicht-String-Werte werden unverändert zurückgegeben.
     *
     * @param null|class-string $className
     */
    protected function normalizeWhitespace(mixed $value, ?string $className = null, ?ReflectionProperty $property = null): mixed
    {
        if (is_string($value) === false) {
            return $value;
        }

        $whitespace = $this->getWhitespace($className, $property);

        return match ($whitespace) {
            null, WhitespaceType::PRESERVE => $value,
            WhitespaceType::REPLACE => str_replace(["\x09", "\x0A", "\x0D"], ' ', $value),
            WhitespaceType::COLLAPSE => $this->collapseWhitespace($value),
        };
    }

    /**
     * Gemäß XSD werden bei collapse nur die Zeichen #x9, #xA und #xD durch
     * Leerzeichen ersetzt, anschließend werden Folgen von Leerzeichen zusammengefasst
     * und führende bzw. nachfolgende Leerzeichen entfernt.
     */
    private function collapseWhitespace(string $value): string
    {
        $value = str_replace(["\x09", "\x0A", "\x0D"], ' ', $value);
        $value = preg_replace('/ +/', ' ', $value) ?? $value;

        return trim($value, ' ');
    }

    private function whitespaceStrength(WhitespaceType $whitespace): int
    {
        return match ($whitespace) {
            WhitespaceType::PRESERVE => 0,
            WhitespaceType::REPLACE => 1,
            WhitespaceType::COLLAPSE => 2,
        };
    }
}
