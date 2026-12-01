<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use BackedEnum;
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Xsd\ListType;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use SplObjectStorage;
use Traversable;

/**
 * Ermittelt Xsd\ListType Deklarationen, validiert Listeneinträge und serialisiert
 * Listen in die XSD lexikalische Form.
 *
 * Ein Listentyp wird entweder auf einer ValueableInterface Klasse (die die
 * Einträge über getValue() bereitstellt) oder auf einer Array-Eigenschaft
 * deklariert. Eine Deklaration auf der Eigenschaft hat Vorrang.
 */
trait ListValidator
{
    use BuiltinTypeValidator;

    /**
     * Liefert die effektive ListType Deklaration. Eine Deklaration auf der
     * Eigenschaft überschreibt die Deklaration der Klasse.
     *
     * @param null|class-string $className
     */
    protected function getListType(?string $className = null, ?ReflectionProperty $property = null): ?ListType
    {
        if ($property !== null) {
            $attribute = $property->getAttributes(ListType::class)[0] ?? null;
            if ($attribute !== null) {
                return $attribute->newInstance();
            }
        }

        if ($className !== null) {
            $reflector = new ReflectionClass($className);

            do {
                $attribute = $reflector->getAttributes(ListType::class)[0] ?? null;
                if ($attribute !== null) {
                    return $attribute->newInstance();
                }
            } while ($reflector = $reflector->getParentClass());
        }

        return null;
    }

    /**
     * Liefert den validierten Eintragstyp als DTO Klasse, Enum Klasse oder
     * normalisierten eingebauten XSD Typ.
     */
    protected function getListItemType(ListType $listType): string
    {
        $itemType = $listType->itemType;

        if ($itemType instanceof BackedEnum) {
            $itemType = $itemType::class;
        }

        if (is_string($itemType) === false || $itemType === '') {
            throw new RuntimeException('List type requires a non-empty itemType.');
        }

        if ($this->isBuiltinType($itemType)) {
            $this->assertSupportedBuiltinType($itemType);

            return $this->normalizeBuiltinType($itemType);
        }

        if (enum_exists($itemType)) {
            return $itemType;
        }

        if (class_exists($itemType) === false) {
            throw new RuntimeException(sprintf('Unknown list item type "%s".', $itemType));
        }

        if (is_a($itemType, ValueableInterface::class, true) === false) {
            throw new RuntimeException(sprintf(
                'List item type "%s" must implement %s or be a built-in XSD type.',
                $itemType,
                ValueableInterface::class,
            ));
        }

        return $itemType;
    }

    /**
     * Wandelt eine Listeneigenschaft in eine Liste von Einträgen um.
     *
     * @return list<mixed>
     */
    protected function toListItems(mixed $items): array
    {
        if ($items === null) {
            return [];
        }

        if (is_array($items)) {
            return array_values($items);
        }

        if ($items instanceof SplObjectStorage) {
            $result = [];
            foreach ($items as $item) {
                $result[] = $item;
            }

            return $result;
        }

        if ($items instanceof Traversable) {
            return array_values(iterator_to_array($items, false));
        }

        throw new RuntimeException(sprintf(
            'List value must be iterable, got %s.',
            get_debug_type($items),
        ));
    }

    /**
     * Validiert alle Einträge und liefert die normalisierten Werte.
     *
     * @return list<mixed>
     */
    protected function normalizeListItems(mixed $items, ListType $listType): array
    {
        $itemType = $this->getListItemType($listType);
        $result = [];

        foreach ($this->toListItems($items) as $item) {
            $result[] = $this->normalizeListItem($item, $itemType);
        }

        return $result;
    }

    /**
     * Validiert einen einzelnen Listeneintrag.
     */
    protected function normalizeListItem(mixed $item, string $itemType): mixed
    {
        if ($item instanceof ValueableInterface) {
            $value = $item->getValue();
        } elseif ($item instanceof BackedEnum) {
            $value = $item->value;
        } else {
            $value = $item;
        }

        return $this->validateListItemValue($itemType, $value);
    }

    /**
     * Prüft einen Listeneintrag gegen seinen deklarierten Typ.
     */
    protected function validateListItemValue(string $itemType, mixed $value): mixed
    {
        if ($this->isBuiltinType($itemType)) {
            return $this->convertBuiltinTypeValue($itemType, $value);
        }

        if (enum_exists($itemType)) {
            /** @var class-string<BackedEnum> $itemType */
            return $this->matchEnumValue($itemType, $value);
        }

        $value = $this->normalizeWhitespace($value, $itemType, null);

        $this->assertEnumerationValue($itemType, $value);
        $this->assertPatternValues($itemType, $value);
        $this->assertStringLength($itemType, $value);
        $this->assertDecimalConstraints($itemType, $value, null);

        return $value;
    }

    /**
     * Serialisiert eine Liste in die XSD lexikalische Form. Die Einträge werden
     * mit genau einem Leerzeichen verbunden; eine leere Liste ergibt einen
     * leeren String.
     */
    protected function formatListForXml(mixed $items, ListType $listType): string
    {
        $itemType = $this->getListItemType($listType);
        $base = $this->getSimpleTypeBase($itemType);
        $parts = [];

        foreach ($this->normalizeListItems($items, $listType) as $value) {
            $parts[] = $this->collapseListToken($this->formatSimpleTypeValue($value, $base));
        }

        return implode(' ', $parts);
    }

    private function collapseListToken(string $value): string
    {
        $value = str_replace(["\x09", "\x0A", "\x0D"], ' ', $value);
        $value = preg_replace('/ +/', ' ', $value) ?? $value;

        return trim($value, ' ');
    }
}
