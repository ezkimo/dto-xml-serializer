<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use BackedEnum;
use ArgumentCountError;
use DateTimeImmutable;
use DateTimeInterface;
use JsonException;
use Laminas\Serializer\Adapter\AdapterInterface;
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Xsd\Attribute;
use MMNewmedia\Xsd\Element;
use MMNewmedia\Xsd\Extension;
use MMNewmedia\Xsd\ListType;
use MMNewmedia\Xsd\RootElement;
use MMNewmedia\Xsd\Sequence;
use MMNewmedia\Xsd\UnionType;
use Override;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use RuntimeException;
use SplObjectStorage;

/**
 * Serialisiert DTOs in eine JSON Repräsentation und erzeugt aus einer JSON Repräsentation wieder DTOs.
 *
 * Die JSON Struktur orientiert sich an den XSD Element Namen: Jede Eigenschaft, die mit dem
 * Element Attribut annotiert ist, wird als Key mit dem XSD Element Namen abgebildet. Simple
 * Content Typen werden als skalare Werte serialisiert. Besitzt ein Simple Content Typ Attribute,
 * wird die Wertmenge um den key "value" für den eigentlichen Inhalt erweitert.
 */
class JsonDtoSerializer implements AdapterInterface
{
    use AllValidator;
    use AssertionValidator;
    use ChoiceValidator;
    use DecimalValidator;
    use EnumerationValidator;
    use ListValidator;
    use PatternValidator;
    use StringLengthValidator;
    use UnionValidator;
    use WhitespaceValidator;

    /**
     * Zuordnung des JSON Wurzelelementnamens zu der fqcn des DTOs.
     *
     * @var array<string, class-string>
     */
    protected array $rootClasses = [];

    public function __construct(array $rootClasses = [])
    {
        $this->rootClasses = $rootClasses;
    }

    #[Override]
    public function serialize(mixed $value): string
    {
        if (!is_object($value)) {
            throw new RuntimeException('Expected an object to serialize.');
        }

        return $this->dtoToJson($value);
    }

    #[Override]
    public function unserialize(string $serialized): mixed
    {
        return $this->jsonToDto($serialized);
    }

    /**
     * Registriert eine Zuordnung von Wurzelelementnamen zu einer DTO Klasse.
     */
    public function setRootClasses(array $rootClasses): void
    {
        $this->rootClasses = $rootClasses;
    }

    /**
     * Wandelt ein DTO Objekt in eine JSON Repräsentation um.
     */
    protected function dtoToJson(object $dto): string
    {
        $reflector = new ReflectionClass($dto);

        $json = json_encode(
            [$this->getRootElementName($reflector) => $this->objectToArray($dto)],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        return $json;
    }

    /**
     * Wandelt eine JSON Repräsentation in ein DTO Objekt um.
     */
    protected function jsonToDto(string $json): object
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Invalid JSON: ' . $exception->getMessage(), 0, $exception);
        }

        if (!is_array($data) || count($data) !== 1) {
            throw new RuntimeException('JSON must contain exactly one root element.');
        }

        $rootName = (string) array_key_first($data);

        if (!isset($this->rootClasses[$rootName])) {
            throw new RuntimeException(sprintf('Unknown root element "%s".', $rootName));
        }

        $root = $this->arrayToObject($this->rootClasses[$rootName], $data[$rootName]);
        if (!is_object($root)) {
            throw new RuntimeException(sprintf('Root element "%s" does not map to an object.', $rootName));
        }

        return $root;
    }

    /**
     * Liefert den Namen des JSON Wurzelelements für die übergebene DTO Klasse.
     */
    protected function getRootElementName(ReflectionClass $reflector): string
    {
        $name = array_search($reflector->getName(), $this->rootClasses, true);
        if ($name !== false) {
            return (string) $name;
        }

        $element = $this->getAttribute($reflector, RootElement::class) ?? $this->getAttribute($reflector, Element::class);
        if ($element !== null) {
            $name = $element->newInstance()->name;
            if ($name !== null) {
                return $name;
            }
        }

        throw new RuntimeException(sprintf('No root element name configured for class "%s".', $reflector->getName()));
    }

    /**
     * Liefert das erste Vorkommen des übergebenen Attributs an der übergebenen Stelle.
     */
    protected function getAttribute(ReflectionClass|ReflectionProperty $reflector, string $attribute): ?ReflectionAttribute
    {
        $attributes = $reflector->getAttributes($attribute);

        return $attributes[0] ?? null;
    }

    /**
     * Liefert die Namen der übergebenen Klasse, die das Element Attribut besitzen. Die Reihenfolge
     * folgt den XSD Sequence Positionen, Eigenschaften ohne Sequence werden an den Anfang gesetzt.
     *
     * @return ReflectionProperty[]
     */
    protected function getElementProperties(ReflectionClass $reflector): array
    {
        if ($this->isAllClass($reflector)) {
            return $this->getAllProperties($reflector);
        }

        $properties = [];
        $index = 0;

        foreach ($reflector->getProperties() as $property) {
            if ($this->getAttribute($property, Element::class) === null) {
                continue;
            }

            if (isset($properties[$property->getName()])) {
                continue;
            }

            $properties[$property->getName()] = [$property, $this->getSequencePosition($property), $index++];
        }

        $properties = array_values($properties);
        usort($properties, fn(array $a, array $b): int => $a[1] <=> $b[1] ?: $a[2] <=> $b[2]);

        return array_column($properties, 0);
    }

    /**
     * Liefert die XSD Sequence Position der übergebenen Eigenschaft.
     */
    protected function getSequencePosition(ReflectionProperty $property): int
    {
        $sequence = $this->getAttribute($property, Sequence::class);
        if ($sequence === null) {
            return 0;
        }

        $arguments = $sequence->getArguments();

        return (int) ($arguments['position'] ?? 0);
    }

    /**
     * Liefert die Eigenschaften der übergebenen Klasse (inklusive der geerbten), die das Attribute
     * Attribut besitzen.
     *
     * @return ReflectionProperty[]
     */
    protected function getAttributeProperties(string $className): array
    {
        $properties = [];
        $reflector = new ReflectionClass($className);

        do {
            foreach ($reflector->getProperties() as $property) {
                if ($this->getAttribute($property, Attribute::class) === null) {
                    continue;
                }

                $properties[$property->getName()] = $property;
            }
        } while ($reflector = $reflector->getParentClass());

        return array_values($properties);
    }

    /**
     * Wandelt ein DTO Objekt rekursiv in ein assoziatives Array um.
     */
    protected function objectToArray(object $dto): array
    {
        $this->assertAllGroups($dto);
        $this->assertChoiceGroups($dto);
        $this->assertAssertions($dto);

        $result = [];
        $reflector = new ReflectionClass($dto);

        foreach ($this->getElementProperties($reflector) as $property) {
            $value = $property->getValue($dto);
            if ($value === null) {
                continue;
            }

            if (
                $value instanceof SplObjectStorage
                && $value->count() === 0
                && $this->getListType(null, $property) === null
            ) {
                continue;
            }

            $element = $this->getAttribute($property, Element::class);
            if ($element === null) {
                continue;
            }

            $name = $this->getElementName($property, $element);

            if ($value instanceof SplObjectStorage) {
                $listType = $this->getListType(null, $property);
                if ($listType !== null) {
                    $result[$name] = $this->listToArray($value, $listType);
                    continue;
                }

                $result[$name] = [];
                foreach ($value as $instance) {
                    $result[$name][] = $this->valueToArray($instance, $element, $property);
                }
                continue;
            }

            $result[$name] = $this->valueToArray($value, $element, $property);
        }

        return $result;
    }

    /**
     * Wandelt einen Eigenschaftswert in seine JSON Repräsentation um.
     */
    protected function valueToArray(
        mixed $value,
        ReflectionAttribute $element,
        ?ReflectionProperty $property = null,
    ): mixed {
        if ($property !== null && $value instanceof ValueableInterface === false) {
            $listType = $this->getListType(null, $property);
            if ($listType !== null) {
                return $this->listToArray($value, $listType);
            }

            $unionType = $this->getUnionType(null, $property);
            if ($unionType !== null) {
                return $this->unionToArray($unionType, $value);
            }
        }

        if ($value instanceof ValueableInterface) {
            return $this->leafToArray($value, $property);
        }

        $value = $this->normalizeWhitespace($value, null, $property);
        $this->assertDecimalConstraints(null, $value, $property);

        if ($value instanceof DateTimeInterface) {
            return $this->formatDateTime($value, $element->newInstance()->type);
        }

        if ($value instanceof BackedEnum) {
            return $this->normalizeWhitespace($value->value, null, $property);
        }

        if (is_object($value)) {
            return $this->objectToArray($value);
        }

        return $value;
    }

    /**
     * Wandelt einen Simple Content Typ in seine JSON Repräsentation um. Besitzt der Typ Attribute,
     * werden diese als eigene Keys abgebildet und der Inhalt unter dem key "value" abgelegt.
     */
    protected function leafToArray(object $leaf, ?ReflectionProperty $property = null): mixed
    {
        $listType = $this->getListType($leaf::class, $property);
        if ($listType !== null) {
            return $this->listToArray($leaf->getValue(), $listType);
        }

        $unionType = $this->getUnionType($leaf::class, $property);
        if ($unionType !== null) {
            return $this->unionToArray($unionType, $leaf->getValue());
        }

        $result = [];

        foreach ($this->getAttributeProperties($leaf::class) as $attributeProperty) {
            $attribute = $this->getAttribute($attributeProperty, Attribute::class);
            $attributeValue = $attributeProperty->getValue($leaf);

            if ($attribute === null || $attributeValue === null) {
                continue;
            }

            $attributeValue = $this->normalizeWhitespace($attributeValue, null, $attributeProperty);
            $this->assertDecimalConstraints(null, $attributeValue, $attributeProperty);

            $result[$this->getAttributeName($attributeProperty, $attribute)] = $attributeValue;
        }

        $value = $this->normalizeValue($leaf->getValue(), $leaf::class, $property);

        if ($result !== []) {
            if ($value !== null) {
                $result['value'] = $value;
            }

            return $result;
        }

        return $value;
    }

    /**
     * Wandelt eine Liste in die JSON Repräsentation um.
     *
     * @return list<mixed>
     */
    protected function listToArray(mixed $items, ListType $listType): array
    {
        $itemType = $this->getListItemType($listType);
        $base = $this->getSimpleTypeBase($itemType);
        $result = [];

        foreach ($this->normalizeListItems($items, $listType) as $value) {
            if ($value instanceof DateTimeInterface) {
                $result[] = $this->formatDateTime($value, $base);
                continue;
            }

            $result[] = $value instanceof BackedEnum ? $value->value : $value;
        }

        return $result;
    }

    /**
     * Wandelt eine Union in die JSON Repräsentation um. Der erste passende
     * Mitgliedstyp bestimmt den PHP Typ des Ergebnisses.
     */
    protected function unionToArray(UnionType $unionType, mixed $value): mixed
    {
        $match = $this->matchUnionValue($unionType, $value);
        $result = $match['value'];

        if ($result instanceof DateTimeInterface) {
            return $this->formatDateTime($result, $this->getSimpleTypeBase($match['type']));
        }

        return $result instanceof BackedEnum ? $result->value : $result;
    }

    /**
     * Erzeugt eine Liste aus einer JSON Array Repräsentation.
     *
     * @return list<mixed>
     */
    protected function arrayToList(mixed $data, ListType $listType): array
    {
        if ($data === null) {
            return [];
        }

        if (is_array($data) === false) {
            throw new RuntimeException(sprintf(
                'Expected a JSON array for list value, got %s.',
                get_debug_type($data),
            ));
        }

        $itemType = $this->getListItemType($listType);
        $result = [];

        foreach ($data as $item) {
            $result[] = $this->arrayToListItem($itemType, $item);
        }

        return $result;
    }

    /**
     * Erzeugt einen einzelnen Listeneintrag aus seiner JSON Repräsentation.
     *
     * DTO Einträge werden als DTO Instanzen rekonstruiert, Enum Einträge als
     * Enum Cases und eingebaute XSD Typen als passende PHP Skalare.
     */
    protected function arrayToListItem(string $itemType, mixed $item): mixed
    {
        if ($this->isBuiltinType($itemType)) {
            return $this->convertBuiltinTypeValue($itemType, $item);
        }

        if (enum_exists($itemType)) {
            /** @var class-string<BackedEnum> $itemType */
            return $itemType::from($this->matchEnumValue($itemType, $item));
        }

        return $this->arrayToObject($itemType, $item);
    }

    /**
     * Normalisiert den Wert eines Simple Content Typs für die JSON Ausgabe.
     */
    protected function normalizeValue(
        mixed $value,
        string $className,
        ?ReflectionProperty $property = null,
    ): mixed {
        $value = $this->normalizeWhitespace($value, $className, $property);
        $this->assertEnumerationValue($className, $value);
        $this->assertPatternValues($className, $value);
        $this->assertStringLength($className, $value);
        $this->assertDecimalConstraints($className, $value, $property);

        if ($value instanceof DateTimeInterface) {
            return $this->formatDateTime($value, $this->getExtensionBase($className));
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        return $value;
    }

    /**
     * Formatiert einen DateTime Wert abhängig vom zugrunde liegenden XSD Typ.
     */
    protected function formatDateTime(DateTimeInterface $value, ?string $type): string
    {
        return match ($type) {
            'xsd:dateTime' => $value->format('Y-m-d\TH:i:sP'),
            default => $value->format('Y-m-d'),
        };
    }

    /**
     * Liefert den Namen einer XML/JSON Eigenschaft aus dem Attribute Attribut.
     */
    protected function getAttributeName(ReflectionProperty $property, ReflectionAttribute $attribute): string
    {
        return $attribute->newInstance()->name ?? $property->getName();
    }

    /**
     * Liefert den Namen eines Elements aus dem Element Attribut. Liefert das Attribut keinen Namen,
     * wird der Name der ReflectionProperty Instanz genommen.
     */
    protected function getElementName(ReflectionProperty $property, ReflectionAttribute $attribute): string
    {
        return $attribute->newInstance()->name ?? $property->getName();
    }

    /**
     * Liefert den Elementtyp einer Eigenschaft aus dem Element Attribut bzw. der Eigenschaftstypisierung.
     */
    protected function getElementType(ReflectionProperty $property, ReflectionAttribute $element): string
    {
        $type = $element->newInstance()->type;

        if (is_string($type) && $type !== '') {
            return $type;
        }

        $propertyType = $property->getType();
        if ($propertyType instanceof ReflectionNamedType) {
            return $propertyType->getName();
        }

        throw new RuntimeException(sprintf('Unable to determine element type for property "%s".', $property->getName()));
    }

    /**
     * Prüft, ob die übergebene Eigenschaft eine Collection (SplObjectStorage) ist.
     */
    protected function isCollection(ReflectionProperty $property): bool
    {
        $type = $property->getType();

        return $type instanceof ReflectionNamedType && $type->getName() === SplObjectStorage::class;
    }

    /**
     * Prüft, ob die übergebene Eigenschaft direkt einen ValueableInterface Typ deklariert.
     */
    protected function isValueableProperty(ReflectionProperty $property): bool
    {
        $type = $property->getType();

        if ($type instanceof ReflectionNamedType === false || $type->isBuiltin()) {
            return false;
        }

        return is_a($type->getName(), ValueableInterface::class, true);
    }

    /**
     * Wandelt einen JSON Wert in das Objekt der übergebenen Klasse um.
     */
    protected function arrayToObject(string $className, mixed $data, ?ReflectionProperty $property = null): mixed
    {
        if (!class_exists($className)) {
            $value = $this->convertScalar($data, $className);
            $value = $this->normalizeWhitespace($value, null, $property);
            $this->assertDecimalConstraints(null, $value, $property);

            return $value;
        }

        if (is_a($className, ValueableInterface::class, true)) {
            return $this->arrayToValueable($className, $data, $property);
        }

        if (!is_array($data)) {
            throw new RuntimeException(sprintf(
                'Expected an object for element of class "%s", got %s.',
                $className,
                get_debug_type($data)
            ));
        }

        return $this->arrayToComplex($className, $data);
    }

    /**
     * Erzeugt ein komplexes DTO aus einem assoziativen Array.
     */
    protected function arrayToComplex(string $className, array $data): object
    {
        $reflector = new ReflectionClass($className);
        $arguments = [];
        $knownKeys = [];

        foreach ($this->getElementProperties($reflector) as $property) {
            $element = $this->getAttribute($property, Element::class);
            if ($element === null) {
                continue;
            }

            $name = $this->getElementName($property, $element);
            $knownKeys[$name] = true;

            if (!array_key_exists($name, $data) || $data[$name] === null) {
                continue;
            }

            $raw = $data[$name];

            if ($this->isCollection($property)) {
                if (is_array($raw) === false || array_is_list($raw) === false) {
                    $raw = [$raw];
                }

                $collection = new SplObjectStorage();
                foreach ($raw as $item) {
                    $collection->offsetSet($this->arrayToObject(
                        $this->getElementType($property, $element),
                        $item,
                        $property,
                    ));
                }

                $arguments[$property->getName()] = $collection;
                continue;
            }

            $listType = $this->getListType(null, $property);
            if ($listType !== null && $this->isValueableProperty($property) === false) {
                $arguments[$property->getName()] = $this->arrayToList($raw, $listType);
                continue;
            }

            $unionType = $this->getUnionType(null, $property);
            if ($unionType !== null && $this->isValueableProperty($property) === false) {
                $match = $this->matchUnionValue($unionType, $raw);
                $arguments[$property->getName()] = $this->coerceToPropertyType($match['value'], $property);
                continue;
            }

            $value = $this->arrayToObject($this->getElementType($property, $element), $raw, $property);
            $arguments[$property->getName()] = $this->coerceToPropertyType($value, $property);
        }

        $this->assertNoUnknownKeys($data, $knownKeys, $className);

        try {
            $dto = $reflector->newInstanceArgs($arguments);
        } catch (ArgumentCountError $exception) {
            throw new RuntimeException(sprintf(
                'Cannot create "%s": missing required element(s) "%s".',
                $className,
                implode('", "', $this->getMissingRequiredArguments($reflector, $arguments))
            ), 0, $exception);
        }

        $this->assertAllGroups($dto);
        $this->assertChoiceGroups($dto);
        $this->assertAssertions($dto);

        return $dto;
    }

    /**
     * Liefert die Namen der Konstruktorparameter, die weder übergeben noch mit einem Defaultwert
     * versehen sind.
     */
    protected function getMissingRequiredArguments(ReflectionClass $reflector, array $arguments): array
    {
        $missing = [];
        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return $missing;
        }

        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->isDefaultValueAvailable()) {
                continue;
            }

            if (!array_key_exists($parameter->getName(), $arguments)) {
                $missing[] = $parameter->getName();
            }
        }

        return $missing;
    }

    /**
     * Erzeugt einen Simple Content Typ aus einem skalaren Wert bzw. einem Array mit Attributen.
     */
    protected function arrayToValueable(
        string $className,
        mixed $data,
        ?ReflectionProperty $property = null,
    ): object {
        $listType = $this->getListType($className, $property);
        if ($listType !== null) {
            $object = $this->createValueableObject($className);
            $object->setValue($this->arrayToList($data, $listType));

            return $object;
        }

        $unionType = $this->getUnionType($className, $property);
        if ($unionType !== null) {
            $object = $this->createValueableObject($className);
            $object->setValue($this->matchUnionValue($unionType, $data)['value']);

            return $object;
        }

        if (is_array($data)) {
            $value = array_key_exists('value', $data) ? $data['value'] : null;
            $attributeData = $data;
            unset($attributeData['value']);
        } else {
            $value = $data;
            $attributeData = [];
        }

        $attributeProperties = $this->getAttributeProperties($className);
        $arguments = [];
        $knownKeys = [];

        foreach ($attributeProperties as $attributeProperty) {
            $attribute = $this->getAttribute($attributeProperty, Attribute::class);
            $name = $this->getAttributeName($attributeProperty, $attribute);
            $knownKeys[$name] = true;

            if (!array_key_exists($name, $attributeData)) {
                continue;
            }

            $attributeValue = $this->normalizeWhitespace($attributeData[$name], null, $attributeProperty);
            $this->assertDecimalConstraints(null, $attributeValue, $attributeProperty);
            $arguments[$attributeProperty->getName()] = $attributeValue;
        }

        $this->assertNoUnknownKeys($attributeData, $knownKeys, $className);

        $reflector = new ReflectionClass($className);
        $object = $reflector->newInstanceArgs($this->completeRequiredArguments($reflector, $arguments));

        $converted = $this->convertValue($value, $className);
        $converted = $this->normalizeWhitespace($converted, $className, $property);
        $this->assertEnumerationValue($className, $converted);
        $this->assertPatternValues($className, $converted);
        $this->assertStringLength($className, $converted);
        $this->assertDecimalConstraints($className, $converted, $property);

        if ($converted !== null) {
            $object->setValue($converted);
        }

        return $object;
    }

    /**
     * Erzeugt eine ValueableInterface Instanz ohne Inhalt.
     */
    protected function createValueableObject(string $className): ValueableInterface
    {
        $reflector = new ReflectionClass($className);
        $object = $reflector->newInstanceArgs($this->completeRequiredArguments($reflector, []));

        if ($object instanceof ValueableInterface === false) {
            throw new RuntimeException(sprintf(
                'Class "%s" must implement %s.',
                $className,
                ValueableInterface::class,
            ));
        }

        return $object;
    }

    /**
     * Ergänzt fehlende, verpflichtende Konstruktorargumente (z.B. Attribute von Simple Content Typen)
     * mit null, sofern der Parameter nullable ist.
     */
    protected function completeRequiredArguments(ReflectionClass $reflector, array $arguments): array
    {
        $constructor = $reflector->getConstructor();
        if ($constructor === null) {
            return $arguments;
        }

        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (array_key_exists($name, $arguments)) {
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                continue;
            }

            if ($parameter->allowsNull()) {
                $arguments[$name] = null;
            }
        }

        return $arguments;
    }

    /**
     * Wirft eine Exception, sofern das Array Keys enthält, die keinem Element/Attribut entsprechen.
     */
    protected function assertNoUnknownKeys(array $data, array $knownKeys, string $className): void
    {
        $unknown = array_diff_key($data, $knownKeys);

        if ($unknown !== []) {
            throw new RuntimeException(sprintf(
                'Unknown element(s) "%s" for class "%s".',
                implode('", "', array_keys($unknown)),
                $className
            ));
        }
    }

    /**
     * Wandelt den Wert eines Simple Content Typs abhängig vom zugrunde liegenden XSD Typ.
     */
    protected function convertValue(mixed $value, string $className): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        $base = $this->getExtensionBase($className);

        return match ($base) {
            'xsd:date', 'xsd:dateTime' => $value === null ? null : new DateTimeImmutable((string) $value),
            'xsd:boolean' => is_string($value) ? filter_var($value, FILTER_VALIDATE_BOOLEAN) : (bool) $value,
            default => $value,
        };
    }

    /**
     * Wandelt einen Wert für XSD Skalartypen, die keiner DTO Klasse entsprechen.
     */
    protected function convertScalar(mixed $value, string $type): mixed
    {
        return match ($type) {
            'xsd:date', 'xsd:dateTime' => $value instanceof DateTimeInterface
                ? $value
                : new DateTimeImmutable((string) $value),
            'xsd:boolean' => is_string($value) ? filter_var($value, FILTER_VALIDATE_BOOLEAN) : (bool) $value,
            default => $value,
        };
    }

    /**
     * Liefert den XSD Basistyp des übergebenen Simple Content Typs. Es wird der komplette
     * Vererbungsbaum durchlaufen.
     */
    protected function getExtensionBase(string $className): ?string
    {
        $reflector = new ReflectionClass($className);

        do {
            $extension = $this->getAttribute($reflector, Extension::class);
            if ($extension !== null) {
                return $extension->newInstance()->getBase();
            }
        } while ($reflector = $reflector->getParentClass());

        return null;
    }

    /**
     * Passt einen Wert an den deklarierten PHP Typ der übergebenen Eigenschaft an.
     */
    protected function coerceToPropertyType(mixed $value, ReflectionProperty $property): mixed
    {
        $type = $property->getType();

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin() === false) {
            return $value;
        }

        return match ($type->getName()) {
            'string' => is_string($value) ? $value : (string) $value,
            'int' => is_int($value) ? $value : (int) $value,
            'float' => is_float($value) ? $value : (float) $value,
            'bool' => is_bool($value) ? $value : (bool) $value,
            default => $value,
        };
    }
}
