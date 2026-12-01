<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use DOMDocument;
use DOMNode;
use MMNewmedia\Xsd\Any;
use MMNewmedia\Xsd\AnyAttribute;
use MMNewmedia\Xsd\Attribute;
use MMNewmedia\Xsd\Schema;
use MMNewmedia\Xsd\WildcardNamespaceType;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use SplObjectStorage;

/**
 * Validiert xs:any und xs:anyAttribute Deklarationen.
 *
 * Geprüft werden die Anzahl der Wildcard-Knoten sowie die deklarierten
 * Namespace-Einschränkungen. processContents bleibt vorerst deklarative
 * Metadaten, da die XML-Deserialisierung noch nicht implementiert ist.
 */
trait AnyValidator
{
    /**
     * Normalisiert den Wert einer #[Any] Eigenschaft zu einer Liste von DOM Knoten.
     *
     * @return list<DOMNode>
     */
    protected function normalizeAnyNodes(mixed $value, string $propertyName): array
    {
        if ($value === null) {
            return [];
        }

        if ($value instanceof DOMDocument) {
            throw new RuntimeException(sprintf(
                'Wildcard element property "%s" must not contain a DOMDocument.',
                $propertyName,
            ));
        }

        if ($value instanceof DOMNode) {
            return [$value];
        }

        if ($value instanceof SplObjectStorage) {
            $items = [];
            foreach ($value as $item) {
                $items[] = $item;
            }
            $value = $items;
        }

        if (!is_array($value)) {
            throw new RuntimeException(sprintf(
                'Wildcard element property "%s" must contain DOMNode values, got %s.',
                $propertyName,
                get_debug_type($value),
            ));
        }

        $nodes = [];
        foreach ($value as $item) {
            if ($item instanceof DOMDocument) {
                throw new RuntimeException(sprintf(
                    'Wildcard element property "%s" must not contain a DOMDocument.',
                    $propertyName,
                ));
            }

            if (!$item instanceof DOMNode) {
                throw new RuntimeException(sprintf(
                    'Wildcard element property "%s" must contain DOMNode values, got %s.',
                    $propertyName,
                    get_debug_type($item),
                ));
            }

            $nodes[] = $item;
        }

        return $nodes;
    }

    /**
     * Liefert alle Eigenschaften einer Klasse inklusive geerbter Eigenschaften,
     * die mit dem übergebenen Attribut annotiert sind.
     *
     * @param class-string $className
     * @param class-string $attributeClass
     * @return list<ReflectionProperty>
     */
    protected function getWildcardProperties(string $className, string $attributeClass): array
    {
        $properties = [];
        $seen = [];
        $reflector = new ReflectionClass($className);

        do {
            foreach ($reflector->getProperties() as $property) {
                if (isset($seen[$property->getName()])) {
                    continue;
                }
                $seen[$property->getName()] = true;

                if ($property->getAttributes($attributeClass) === []) {
                    continue;
                }

                $properties[] = $property;
            }
        } while ($reflector = $reflector->getParentClass());

        return $properties;
    }

    /**
     * Ermittelt den targetNamespace aus dem #[Schema] Attribut der Klasse bzw. ihrer Elternklassen.
     *
     * @param class-string $className
     */
    protected function getWildcardTargetNamespace(string $className): ?string
    {
        $reflector = new ReflectionClass($className);

        do {
            $schema = $reflector->getAttributes(Schema::class)[0] ?? false;
            if ($schema !== false) {
                $targetNamespace = $schema->newInstance()->targetNamespace;

                return $targetNamespace === '' ? null : $targetNamespace;
            }
        } while ($reflector = $reflector->getParentClass());

        return null;
    }

    /**
     * Prüft, ob ein Namespace zu den deklarierten Wildcard-Einschränkungen passt.
     *
     * @param list<string> $constraints
     */
    protected function wildcardNamespaceMatches(
        string $namespace,
        array $constraints,
        ?string $targetNamespace,
    ): bool {
        if ($constraints === []) {
            return true;
        }

        foreach ($constraints as $constraint) {
            if ($constraint === WildcardNamespaceType::ANY->value) {
                return true;
            }

            if ($constraint === WildcardNamespaceType::LOCAL->value && $namespace === '') {
                return true;
            }

            if (
                $constraint === WildcardNamespaceType::TARGET->value
                && $targetNamespace !== null
                && $namespace === $targetNamespace
            ) {
                return true;
            }

            if (
                $constraint === WildcardNamespaceType::OTHER->value
                && $namespace !== ''
                && $namespace !== $targetNamespace
            ) {
                return true;
            }

            if (!str_starts_with($constraint, '##') && $namespace === $constraint) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $constraints
     */
    protected function assertWildcardNamespace(
        string $namespace,
        array $constraints,
        ?string $targetNamespace,
        string $context,
    ): void {
        if ($this->wildcardNamespaceMatches($namespace, $constraints, $targetNamespace)) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Namespace "%s" is not allowed by %s (constraint: %s).',
            $namespace === '' ? '(none)' : $namespace,
            $context,
            implode(', ', $constraints),
        ));
    }

    /**
     * Prüft minOccurs/maxOccurs und die Namespace-Einschränkungen aller #[Any] Eigenschaften.
     */
    protected function assertAnyConstraints(object $dto): void
    {
        $targetNamespace = $this->getWildcardTargetNamespace($dto::class);

        foreach ($this->getWildcardProperties($dto::class, Any::class) as $property) {
            $attribute = $property->getAttributes(Any::class)[0] ?? false;
            if ($attribute === false) {
                continue;
            }

            $any = $attribute->newInstance();
            $minOccurs = $any->minOccurs ?? 1;
            $maxOccurs = $any->maxOccurs ?? 1;

            if ($minOccurs < 0 || $maxOccurs < 1 || $minOccurs > $maxOccurs) {
                throw new RuntimeException(sprintf(
                    'Invalid wildcard element property "%s": minOccurs %d must not exceed maxOccurs %d.',
                    $property->getName(),
                    $minOccurs,
                    $maxOccurs,
                ));
            }

            $nodes = $this->normalizeAnyNodes($property->getValue($dto), $property->getName());
            $count = count($nodes);

            if ($count < $minOccurs) {
                throw new RuntimeException(sprintf(
                    'Wildcard element property "%s" requires at least %d node(s), got %d.',
                    $property->getName(),
                    $minOccurs,
                    $count,
                ));
            }

            if ($count > $maxOccurs) {
                throw new RuntimeException(sprintf(
                    'Wildcard element property "%s" allows at most %d node(s), got %d.',
                    $property->getName(),
                    $maxOccurs,
                    $count,
                ));
            }

            foreach ($nodes as $node) {
                $this->assertWildcardNamespace(
                    $node->namespaceURI ?? '',
                    $any->namespace,
                    $targetNamespace,
                    sprintf('wildcard element property "%s"', $property->getName()),
                );
            }
        }
    }

    /**
     * Prüft die Namespace-Einschränkungen aller #[AnyAttribute] Eigenschaften.
     */
    protected function assertAnyAttributeConstraints(object $dto): void
    {
        $targetNamespace = $this->getWildcardTargetNamespace($dto::class);
        $explicitAttributes = [];

        foreach ($this->getWildcardProperties($dto::class, Attribute::class) as $property) {
            $attribute = $property->getAttributes(Attribute::class)[0] ?? false;
            if ($attribute === false || $property->getValue($dto) === null) {
                continue;
            }

            $explicitAttributes[$attribute->newInstance()->name ?? $property->getName()] = true;
        }

        foreach ($this->getWildcardProperties($dto::class, AnyAttribute::class) as $property) {
            $attribute = $property->getAttributes(AnyAttribute::class)[0] ?? false;
            if ($attribute === false) {
                continue;
            }

            $value = $property->getValue($dto);
            if ($value === null) {
                continue;
            }

            if (!is_array($value)) {
                throw new RuntimeException(sprintf(
                    'Wildcard attribute property "%s" must be an associative array, got %s.',
                    $property->getName(),
                    get_debug_type($value),
                ));
            }

            $anyAttribute = $attribute->newInstance();

            foreach ($value as $name => $_) {
                if (!is_string($name)) {
                    throw new RuntimeException(sprintf(
                        'Wildcard attribute property "%s" must use string keys, got %s.',
                        $property->getName(),
                        get_debug_type($name),
                    ));
                }

                [$namespace, $localName] = $this->parseClarkAttributeName($name);

                if ($namespace === '' && isset($explicitAttributes[$localName])) {
                    continue;
                }

                $this->assertWildcardNamespace(
                    $namespace,
                    $anyAttribute->namespace,
                    $targetNamespace,
                    sprintf('wildcard attribute "%s"', $name),
                );
            }
        }
    }

    /**
     * Zerlegt einen Attributnamen in Clark Notation in Namespace und lokalen Namen.
     *
     * @return array{0: string, 1: string}
     */
    protected function parseClarkAttributeName(string $name): array
    {
        if ($name === '') {
            throw new RuntimeException('Wildcard attribute names must not be empty.');
        }

        if ($name[0] !== '{') {
            return ['', $name];
        }

        $end = strpos($name, '}');
        if ($end === false) {
            throw new RuntimeException(sprintf(
                'Invalid Clark notation for wildcard attribute "%s".',
                $name,
            ));
        }

        $namespace = substr($name, 1, $end - 1);
        $localName = substr($name, $end + 1);

        if ($namespace === '' || $localName === '') {
            throw new RuntimeException(sprintf(
                'Invalid Clark notation for wildcard attribute "%s".',
                $name,
            ));
        }

        return [$namespace, $localName];
    }
}
