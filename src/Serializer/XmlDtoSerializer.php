<?php

declare(strict_types=1);

namespace MMNewmedia\Serializer;

use BackedEnum;
use DateTimeInterface;
use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;
use Laminas\Serializer\Adapter\AdapterInterface;
use LogicException;
use MMNewmedia\Data\SequenceHeap;
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Xsd\Any;
use MMNewmedia\Xsd\AnyAttribute;
use MMNewmedia\Xsd\Attribute;
use MMNewmedia\Xsd\ComplexType;
use MMNewmedia\Xsd\Element;
use MMNewmedia\Xsd\MixedContent;
use MMNewmedia\Xsd\RootElement;
use MMNewmedia\Xsd\Schema;
use MMNewmedia\Xsd\Sequence;
use MMNewmedia\Xsd\SimpleContent;
use MMNewmedia\Xsd\Text;
use MMNewmedia\Xsd\XsiType;
use Override;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use SplObjectStorage;

class XmlDtoSerializer implements AdapterInterface
{
    use AllValidator;
    use AnyValidator;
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
     * Reservierter Namespace für xsi:type.
     */
    private const string XSI_NAMESPACE = 'http://www.w3.org/2001/XMLSchema-instance';

    /**
     * Reservierter Prefix für den XSI Namespace.
     */
    private const string XSI_PREFIX = 'xsi';

    /**
     * Zwischengespeicherte Zuordnung von Namespace URI zu Namespace Prefix.
     *
     * @var array<string, string>
     */
    protected array $namespaceMapping = [];

    /**
     * Explizite Zuordnung von Namespace URI zu Namespace Prefix. Hat Vorrang vor
     * den aus der Namespace Enumeration abgeleiteten Prefixen.
     *
     * @var array<string, string>
     */
    protected array $namespacePrefixes = [];

    /**
     * fqcn der zu Namespace Enumeration
     * @var null|string
     */
    protected ?string $namespaces = null;

    /**
     * Ob für Kindelemente die im Element-Attribut deklarierten Namespaces den Vorrang vor der
     * targetNamespace des Schema-Attributs der Elternklasse haben.
     *
     * Das CII Modell serialisiert alle Kindelemente eines komplexen Typs in dessen
     * Schema targetNamespace (Element-Deklarationen sind dort unzuverlässig). Das UBL Modell
     * deklariert den Namespace dagegen je Kindelement im Element-Attribut.
     *
     * @var bool
     */
    protected bool $usePropertyNamespaces = false;

    #[Override]
    public function serialize(mixed $value): string
    {
        return $this->dtoToXml($value);
    }

    #[Override]
    public function unserialize(string $serialized): mixed
    {
        return $this->xmlToDto($serialized);
    }

    /**
     * Wandelt ein DTO Objekt in eine XML Repräsentation um. Dabei wird die Klasse des DTOs auf das 
     * Vorhandensein des Element-Attributs überprüft, um den Namen und Namespace des Wurzelelements zu ermitteln. Anschließend 
     * wird ein DOMDocument erstellt und die serializeObject Methode aufgerufen, um das DTO rekursiv in XML Knoten umzuwandeln. 
     * Am Ende wird die XML Repräsentation als String zurückgegeben.
     * 
     * @param object $dto Das zu serialisierende DTO Objekt
     * @return string Die XML Repräsentation des DTOs
     */
    protected function dtoToXml(object $dto): string
    {
        $reflector = new ReflectionClass($dto);
        $rootAttribute = $reflector->getAttributes(RootElement::class)[0] ?? false;

        if ($rootAttribute === false) {
            throw new RuntimeException('Missing #[RootElement] attribute');
        }

        /** @var \ReflectionAttribute<\MMNewmedia\Xsd\RootElement> $rootAttribute */
        $rootName = $rootAttribute->newInstance()->name ?? $reflector->getShortName();
        $rootNamespace = $this->getElementNamespace($reflector, $rootAttribute);

        // Alle tatsächlich verwendeten Namespaces sammeln, bevor das DOM aufgebaut
        // wird. Nur diese werden später auf dem Wurzelelement deklariert.
        $usedNamespaces = $this->collectUsedNamespaces($dto);
        if ($rootNamespace !== null && $rootNamespace !== '') {
            $usedNamespaces[$rootNamespace] = $rootName;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $qualifiedRootName = $this->getElementQualifiedName($rootName, $rootNamespace);
        $rootNode = $dom->createElementNs($rootNamespace, $qualifiedRootName);
        $dom->appendChild($rootNode);

        $this->declareNamespaces($rootNode, $usedNamespaces);
        $this->setElementAttributes($rootNode, $dto);
        $this->applyXsiType($rootNode, $dto);

        $this->serializeObject($dto, $rootNode, $dom);

        return $dom->saveXML();
    }

    protected function xmlToDto(string $xml): string
    {
        return '';
    }

    /**
     * Ordnet die Eigenschaften eines Objekts nach XML Sequence Positionen
     * 
     * @param array $properties
     * @return SequenceHeap
     */
    protected function generateSequenceHeap(array $properties): SequenceHeap
    {
        $sequenceHeap = new SequenceHeap();
        $sequences = array_filter($properties, fn($property) => $property->getAttributes(Sequence::class) !== []);
        foreach ($sequences as $element) {
            $sequenceHeap->insert($element);
        }

        return $sequenceHeap;
    }

    /**
     * Liefert die zu serialisierenden Eigenschaften in der richtigen Reihenfolge.
     *
     * xs:all Gruppen ignorieren #[Sequence] und werden in Deklarationsreihenfolge
     * ausgegeben. Alle anderen Klassen verwenden weiterhin den SequenceHeap.
     *
     * @return iterable<ReflectionProperty>
     */
    protected function getOrderedProperties(ReflectionClass $reflector): iterable
    {
        if ($this->isAllClass($reflector)) {
            yield from $this->getAllProperties($reflector);

            return;
        }

        yield from $this->generateSequenceHeap($reflector->getProperties());
    }

    /**
     * Liefert alle Eigenschaften der übergebenen Klasse, die das Attribute Attribut besitzen
     * 
     * @param string $className
     * @return ReflectionProperty[]
     */
    public function getElementAttributes(string $className): array
    {
        $attributes = [];
        $reflector = new ReflectionClass($className);
        
        $properties = $reflector->getProperties();
        $attributes = array_filter(
            $properties, 
            fn(ReflectionProperty $property) => $property->getAttributes(Attribute::class) !== []
        );

        return $attributes;
    }

    /**
     * Liefert den Namen eines Elements aus dem Element-Attribut zu ermitteln. Liefert das Attribut
     * keinen Namen, wird der Name der ReflectionProperty Instanz genommen.
     *
     * @param ReflectionProperty $element
     * @param ReflectionAttribute<Element|RootElement> $attribute
     * @return string
     */
    protected function getElementName(ReflectionProperty $element, ReflectionAttribute $attribute): string
    {
        $name = null;
        $elementAttribute = $attribute->newInstance();

        if ($elementAttribute->name !== null) {
            $name = $elementAttribute->name;
        }

        if ($name === null) {
            $name = $element->getName();
        }

        return $name;
    }

    /**
     * Liefert den Namespace des übergebenen Elements.
     *
     * Psalm behandelt ReflectionAttribute<T> als invariant. Da das Attribut sowohl
     * vom Typ Element als auch vom Typ RootElement gelesen werden kann, wird die
     * Vereinigung ausserhalb der Generics notiert.
     *
     * @param ReflectionClass|ReflectionProperty $element
     * @param ReflectionAttribute<Element>|ReflectionAttribute<RootElement> $attribute
     * @return null|string
     */
    protected function getElementNamespace(ReflectionClass|ReflectionProperty $element, ReflectionAttribute $attribute): ?string
    {
        $namespace = $attribute->newInstance()->namespace;

        if ($namespace instanceof BackedEnum) {
            return (string) $namespace->value;
        }

        return $namespace;
    }

    /**
     * Ermittelt den Namespace eines Kindelements.
     *
     * Sofern usePropertyNamespaces aktiv ist, gewinnt die im Element-Attribut der Eigenschaft
     * deklarierte Namespace. Andernfalls wird der targetNamespace des Schema-Attributs der
     * Klasse verwendet (Standard-Verhalten des CII Modells).
     *
     * @param ReflectionProperty $property
     * @param ReflectionAttribute<Element> $elementAttribute
     * @param ReflectionAttribute<Schema>|false $schema
     * @return null|string
     */
    protected function resolveElementNamespace(
        ReflectionProperty $property,
        ReflectionAttribute $elementAttribute,
        ReflectionAttribute|false $schema
    ): ?string {
        $schemaNamespace = $schema !== false
            ? $schema->newInstance()->targetNamespace
            : null;
        $propertyNamespace = $this->getElementNamespace($property, $elementAttribute);

        if ($this->usePropertyNamespaces === true) {
            return $propertyNamespace ?? $schemaNamespace;
        }

        return $schemaNamespace ?? $propertyNamespace;
    }

    /**
     * Liefert den voll qualifizierten Namen des XML Knotens
     *
     * @param string $elementName
     * @param null|string $elementNamespace
     * @return string
     */
    protected function getElementQualifiedName(string $elementName, ?string $elementNamespace): string
    {
        if ($elementNamespace === null || $elementNamespace === '') {
            throw new LogicException(sprintf(
                'No XML namespace configured for element "%s". Configure a namespace and a prefix with %s::setNamespacePrefixes() or setNamespaces().',
                $elementName,
                self::class,
            ));
        }

        return $this->resolvePrefix($elementNamespace, $elementName) . ':' . $elementName;
    }

    /**
     * Liefert den XML Namespace Prefix für die übergebene Namespace URI.
     *
     * Explizit über setNamespacePrefixes() konfigurierte Prefixe werden unverändert
     * (inklusive Groß-/Kleinschreibung) übernommen. Fehlt ein expliziter Eintrag,
     * wird auf den aus der Namespace Enumeration abgeleiteten Prefix zurückgegriffen;
     * dieser wird - wie bisher - kleingeschrieben.
     *
     * @param string $namespace Die Namespace URI
     * @param null|string $elementName Der Name des betroffenen Elements für Fehlermeldungen
     * @return string
     *
     * @throws LogicException Wenn für die URI kein Prefix konfiguriert oder der
     *                        abgeleitete Prefix ungültig ist.
     */
    protected function resolvePrefix(string $namespace, ?string $elementName = null): string
    {
        if ($namespace === self::XSI_NAMESPACE) {
            return self::XSI_PREFIX;
        }

        if (array_key_exists($namespace, $this->namespacePrefixes) === true) {
            return $this->namespacePrefixes[$namespace];
        }

        $mapping = $this->getNamespaceMapping();
        if (array_key_exists($namespace, $mapping) === false) {
            throw new LogicException(sprintf(
                'No XML prefix configured for namespace "%s"%s. Configure it with %s::setNamespacePrefixes() or setNamespaces().',
                $namespace,
                $elementName !== null ? sprintf(' (element "%s")', $elementName) : '',
                self::class,
            ));
        }

        $prefix = strtolower($mapping[$namespace]);
        if ($this->isValidPrefix($prefix) === false) {
            throw new LogicException(sprintf(
                'Invalid XML namespace prefix "%s" derived for namespace "%s"%s. Configure a valid prefix with %s::setNamespacePrefixes().',
                $prefix,
                $namespace,
                $elementName !== null ? sprintf(' (element "%s")', $elementName) : '',
                self::class,
            ));
        }

        if ($prefix === self::XSI_PREFIX) {
            throw new LogicException(sprintf(
                'The XML namespace prefix "%s" is reserved for namespace "%s". Configure another prefix for namespace "%s" with %s::setNamespacePrefixes().',
                self::XSI_PREFIX,
                self::XSI_NAMESPACE,
                $namespace,
                self::class,
            ));
        }

        return $prefix;
    }

    /**
     * Prüft, ob der übergebene Wert ein gültiger, nicht reservierter XML Prefix ist.
     *
     * @param string $prefix
     * @return bool
     */
    protected function isValidPrefix(string $prefix): bool
    {
        if (preg_match('/^[\p{L}_][\p{L}\p{N}._\-\x{B7}\p{M}]*$/u', $prefix) !== 1) {
            return false;
        }

        return in_array(strtolower($prefix), ['xml', 'xmlns'], true) === false;
    }

    /**
     * Sammelt alle Namespace URIs, die im zu serialisierenden Dokument tatsächlich
     * verwendet werden, zusammen mit dem ersten Elementnamen je URI.
     *
     * @param object $dto Das zu serialisierende DTO
     * @return array<string, string> Namespace URI zu Elementname
     */
    protected function collectUsedNamespaces(object $dto): array
    {
        $used = [];
        $this->collectObjectNamespaces($dto, $used);

        return $used;
    }

    /**
     * Durchläuft das DTO rekursiv mit denselben Regeln wie serializeObject() und
     * sammelt die dabei verwendeten Namespaces.
     *
     * @param object $dto
     * @param array<string, string> $used
     * @return void
     */
    protected function collectObjectNamespaces(object $dto, array &$used): void
    {
        $reflector = new ReflectionClass($dto);
        $schema = $reflector->getAttributes(Schema::class)[0] ?? false;

        // Attribute sind ungeordnet und besitzen keine Sequence. Wildcard-Attribute
        // werden daher unabhängig vom SequenceHeap eingesammelt.
        $this->collectWildcardAttributeNamespaces($dto, $used);
        $this->collectXsiTypeNamespaces($dto, $used);

        foreach ($this->getOrderedProperties($reflector) as $property) {
            $value = $property->getValue($dto);
            if ($value === null || ($value instanceof SplObjectStorage && $value->count() === 0)) {
                continue;
            }

            $anyAttribute = $property->getAttributes(Any::class)[0] ?? false;
            if ($anyAttribute !== false) {
                foreach ($this->normalizeAnyNodes($value, $property->getName()) as $node) {
                    $this->collectNodeNamespaces($node, $used);
                }

                continue;
            }

            $elementAttribute = $property->getAttributes(Element::class)[0] ?? false;
            if ($elementAttribute === false) {
                continue;
            }

            $nodeName = $this->getElementName($property, $elementAttribute);
            $nodeNamespace = $this->resolveElementNamespace($property, $elementAttribute, $schema);

            if ($nodeNamespace !== null && $nodeNamespace !== '' && array_key_exists($nodeNamespace, $used) === false) {
                $used[$nodeNamespace] = $nodeName;
            }

            if (is_object($value)) {
                $this->collectWildcardAttributeNamespaces($value, $used);
            }

            if (is_object($value) && $this->isComplexType($value::class)) {
                $this->collectObjectNamespaces($value, $used);
            } elseif ($value instanceof SplObjectStorage && $elementAttribute->newInstance()->maxOccurs > 1) {
                foreach ($value as $instance) {
                    if (!is_object($instance)) {
                        continue;
                    }

                    $this->collectWildcardAttributeNamespaces($instance, $used);

                    if ($this->isComplexType($instance::class)) {
                        $this->collectObjectNamespaces($instance, $used);
                    }
                }
            }
        }
    }

    /**
     * Sammelt die Namespaces aller #[AnyAttribute] Eigenschaften des übergebenen Objekts.
     *
     * @param array<string, string> $used
     */
    protected function collectWildcardAttributeNamespaces(object $object, array &$used): void
    {
        foreach ($this->getWildcardProperties($object::class, AnyAttribute::class) as $property) {
            $value = $property->getValue($object);
            if (!is_array($value)) {
                continue;
            }

            foreach (array_keys($value) as $name) {
                if (!is_string($name)) {
                    continue;
                }

                [$namespace, $localName] = $this->parseClarkAttributeName($name);

                if ($namespace !== '' && array_key_exists($namespace, $used) === false) {
                    $used[$namespace] = $localName;
                }
            }
        }
    }

    /**
     * Sammelt die Namespaces für ein eventuell vorhandenes xsi:type.
     *
     * @param array<string, string> $used
     */
    protected function collectXsiTypeNamespaces(object $object, array &$used): void
    {
        $reflector = new ReflectionClass($object);
        $xsiType = $reflector->getAttributes(XsiType::class)[0] ?? null;

        if ($xsiType === null) {
            return;
        }

        $typeName = $this->getXsiTypeName($object);
        $typeNamespace = $this->getXsiTypeNamespace($object);

        if (array_key_exists(self::XSI_NAMESPACE, $used) === false) {
            $used[self::XSI_NAMESPACE] = 'type';
        }

        if (array_key_exists($typeNamespace, $used) === false) {
            $used[$typeNamespace] = $typeName;
        }
    }

    /**
     * Sammelt die Namespaces eines Wildcard-Knotens und seiner Kindknoten.
     *
     * @param array<string, string> $used
     */
    protected function collectNodeNamespaces(DOMNode $node, array &$used): void
    {
        if ($node instanceof DOMElement) {
            $namespace = $node->namespaceURI;
            if ($namespace !== null && $namespace !== '' && array_key_exists($namespace, $used) === false) {
                $used[$namespace] = $node->localName ?? $node->nodeName;
            }

            foreach ($node->attributes as $attribute) {
                if (!$attribute instanceof DOMAttr) {
                    continue;
                }

                $attributeNamespace = $attribute->namespaceURI;
                if (
                    $attributeNamespace === null
                    || $attributeNamespace === ''
                    || $attributeNamespace === 'http://www.w3.org/2000/xmlns/'
                ) {
                    continue;
                }

                if (array_key_exists($attributeNamespace, $used) === false) {
                    $used[$attributeNamespace] = $attribute->localName ?? $attribute->nodeName;
                }
            }
        }

        foreach ($node->childNodes as $child) {
            $this->collectNodeNamespaces($child, $used);
        }
    }

    /**
     * Deklariert die verwendeten Namespaces genau einmal auf dem Wurzelelement.
     *
     * @param DOMElement $root
     * @param array<string, string> $usedNamespaces Namespace URI zu Elementname
     * @return void
     *
     * @throws LogicException Wenn zwei verwendete Namespaces auf denselben Prefix abbilden.
     */
    protected function declareNamespaces(DOMElement $root, array $usedNamespaces): void
    {
        $prefixToNamespace = [];

        foreach ($usedNamespaces as $namespace => $elementName) {
            $prefix = $this->resolvePrefix($namespace, $elementName);

            if (isset($prefixToNamespace[$prefix]) && $prefixToNamespace[$prefix] !== $namespace) {
                throw new LogicException(sprintf(
                    'Duplicate XML namespace prefix "%s" for namespaces "%s" and "%s". Configure unique prefixes with %s::setNamespacePrefixes().',
                    $prefix,
                    $prefixToNamespace[$prefix],
                    $namespace,
                    self::class,
                ));
            }

            $prefixToNamespace[$prefix] = $namespace;
        }

        foreach ($prefixToNamespace as $prefix => $namespace) {
            $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:' . $prefix, $namespace);
        }
    }

    /**
     * Liefert den Wert eines Simple Content Elements
     * 
     * @param ReflectionProperty $element
     * @return null|string
     */
    protected function getElementValue(ReflectionProperty $element, object $object): ?string
    {
        $result = null;
        $value = $element->getValue($object);

        $className = $value instanceof ValueableInterface ? $value::class : null;
        $listType = $this->getListType($className, $element);
        $unionType = $this->getUnionType($className, $element);

        if ($listType !== null) {
            return $this->formatListForXml(
                $value instanceof ValueableInterface ? $value->getValue() : $value,
                $listType,
            );
        }

        if ($unionType !== null) {
            return $this->formatUnionForXml(
                $unionType,
                $value instanceof ValueableInterface ? $value->getValue() : $value,
            );
        }

        if (is_object($value) && $value instanceof ValueableInterface) {
            $result = $this->normalizeWhitespace($value->getValue(), $value::class, $element);
            $this->assertEnumerationValue($value::class, $result);
            $this->assertPatternValues($value::class, $result);
            $this->assertStringLength($value::class, $result);
            $this->assertDecimalConstraints($value::class, $result, $element);

            if ($result instanceof DateTimeInterface) {
                $result = $this->formatXmlSimpleValue(
                    $result,
                    $this->getSimpleTypeBase($value::class),
                );
            }
        } elseif ($value instanceof DateTimeInterface) {
            $elementAttribute = $element->getAttributes(Element::class)[0] ?? false;
            $type = $elementAttribute !== false ? $elementAttribute->newInstance()->type : null;

            $result = $this->formatXmlSimpleValue($value, $type);
        } elseif (is_scalar($value)) {
            $result = $this->normalizeWhitespace($value, null, $element);
            $this->assertDecimalConstraints(null, $result, $element);
        }

        if (is_bool($result)) {
            return $result ? 'true' : 'false';
        }

        return strval($result);
    }

    /**
     * Formatiert einen Wert in seine XSD lexikalische Form für die XML Ausgabe.
     *
     * DateTime Werte werden abhängig vom deklarierten XSD Typ formatiert
     * (`xsd:date` als Datum, `xsd:dateTime` inklusive Uhrzeit und Zeitzone).
     */
    protected function formatXmlSimpleValue(mixed $value, ?string $type): string
    {
        return $this->formatSimpleTypeValue(
            $value,
            $type === null || $type === '' ? null : $this->normalizeBuiltinType($type),
        );
    }

    /**
     * Liefert das effektive Namespace Mapping Array.
     *
     * Sofern explizit Prefixe über setNamespacePrefixes() konfiguriert wurden,
     * haben diese Vorrang vor den aus der Namespace Enumeration abgeleiteten
     * Prefixen. Für URIs ohne expliziten Eintrag wird auf die Enumeration
     * zurückgegriffen.
     *
     * @return array<string, string>
     */
    public function getNamespaceMapping(): array
    {
        if ($this->namespaceMapping !== []) {
            return $this->namespaceMapping;
        }

        $mapping = $this->getEnumNamespaceMapping();

        if ($this->namespacePrefixes !== []) {
            $mapping = array_merge($mapping, $this->namespacePrefixes);
        }

        return $this->namespaceMapping = $mapping;
    }

    /**
     * Liefert die aus der Namespace Enumeration abgeleiteten Prefixe.
     *
     * @return array<string, string>
     */
    private function getEnumNamespaceMapping(): array
    {
        if ($this->namespaces === null) {
            return [];
        }

        return array_map(
            fn(string $value): string => ($pos = strrpos($value, '_')) !== false
                ? substr($value, $pos + 1)
                : $value,
            array_column($this->namespaces::cases(), 'name', 'value')
        );
    }

    /**
     * Liefert den Namen der Elternklasse bei vererbten Klassen
     * Es wird der komplette Vererbungsbaum durchlaufen, bis die Root Klasse gefunden wurde.
     *
     * @param string $className
     * @return string
     */
    protected function getRootClass(string $className): string
    {
        $root = $className;
        $reflector = new ReflectionClass($className);
        while ($reflector = $reflector->getParentClass()) {
            $root = $reflector->getName();
        }

        return $root;
    }

    /**
     * Liefert die Target Namespace Eigenschaft des übergebenen Elements
     * Besitzt das übergenene Element kein Schema Attribut, wird false als Ergebnis geliefert.
     *
     * @param object $element
     * @return ReflectionAttribute<Schema>|false
     */
    protected function getSchema(object $element): ReflectionAttribute|false
    {
        $reflector = new ReflectionClass($element);
        $schema = $reflector->getAttributes(Schema::class)[0] ?? false;

        return $schema;
    }

    /**
     * Liefert den lokalen Typnamen für xsi:type.
     *
     * Der Name stammt aus #[XsiType]. Fehlt er dort, wird der Name des
     * #[ComplexType] Attributs verwendet.
     */
    protected function getXsiTypeName(object $object): string
    {
        $reflector = new ReflectionClass($object);
        $xsiType = $reflector->getAttributes(XsiType::class)[0]->newInstance();

        if ($xsiType->name !== null && $xsiType->name !== '') {
            return $xsiType->name;
        }

        $complexType = $reflector->getAttributes(ComplexType::class)[0] ?? null;
        if ($complexType !== null) {
            $name = $complexType->newInstance()->name;
            if ($name !== null && $name !== '') {
                return $name;
            }
        }

        throw new RuntimeException(sprintf(
            'Class "%s" uses #[XsiType] but declares no type name. Set #[XsiType(name: ...)] or #[ComplexType(name: ...)].',
            $reflector->getName(),
        ));
    }

    /**
     * Liefert den Namespace für xsi:type.
     *
     * Der Namespace stammt aus #[XsiType]. Fehlt er dort, wird der
     * targetNamespace des #[Schema] Attributs verwendet.
     */
    protected function getXsiTypeNamespace(object $object): string
    {
        $reflector = new ReflectionClass($object);
        $xsiType = $reflector->getAttributes(XsiType::class)[0]->newInstance();

        if ($xsiType->namespace !== null && $xsiType->namespace !== '') {
            return $xsiType->namespace;
        }

        $schema = $reflector->getAttributes(Schema::class)[0] ?? null;
        if ($schema !== null) {
            $namespace = $schema->newInstance()->targetNamespace;
            if ($namespace !== null && $namespace !== '') {
                return $namespace;
            }
        }

        throw new RuntimeException(sprintf(
            'Class "%s" uses #[XsiType] but declares no type namespace. Set #[XsiType(namespace: ...)] or #[Schema(targetNamespace: ...)].',
            $reflector->getName(),
        ));
    }

    /**
     * Setzt xsi:type auf einem Element, sofern die Laufzeitklasse ein
     * #[XsiType] Attribut besitzt.
     */
    protected function applyXsiType(DOMElement $element, mixed $value): void
    {
        if (!is_object($value)) {
            return;
        }

        $reflector = new ReflectionClass($value);
        if ($reflector->getAttributes(XsiType::class) === []) {
            return;
        }

        $typeName = $this->getXsiTypeName($value);
        $typeNamespace = $this->getXsiTypeNamespace($value);
        $prefix = $this->resolvePrefix($typeNamespace, $typeName);

        $element->setAttributeNS(
            self::XSI_NAMESPACE,
            self::XSI_PREFIX . ':type',
            $prefix . ':' . $typeName,
        );
    }

    /**
     * Prüft, ob die Klasse gemischten Inhalt erlaubt.
     *
     * #[MixedContent] hat Vorrang vor dem veralteten ComplexType::$mixed.
     */
    protected function isMixedContent(object $class): bool
    {
        $reflector = $class instanceof ReflectionClass ? $class : new ReflectionClass($class);

        $current = $reflector;
        do {
            $mixedContent = $current->getAttributes(MixedContent::class)[0] ?? null;
            if ($mixedContent !== null) {
                return $mixedContent->newInstance()->value ?? true;
            }
        } while ($current = $current->getParentClass());

        $current = $reflector;
        do {
            $complexType = $current->getAttributes(ComplexType::class)[0] ?? null;
            if ($complexType !== null) {
                return $complexType->newInstance()->mixed === true;
            }
        } while ($current = $current->getParentClass());

        return false;
    }

    /**
     * Versucht zu ermitteln, ob die übergebene Klasse ein XSD ComplexType Element darstellt.
     * 
     * @param string $className
     * @return bool
     */
    protected function isComplexType(string $className): bool
    {
        $result = false;
        $isSimpleContent = $this->isSimpleContent($className);

        if ($isSimpleContent === false) {
            $reflector = new ReflectionClass($className);
            $complexType = $reflector->getAttributes(ComplexType::class)[0] ?? false;

            if ($complexType !== false) {
                $result = true;
            }
        }

        return $result;
    }

    /**
     * Versucht zu ermitteln, ob das zu erzeugende Element ein SimpleContent Attribute besitzt.
     * Dabei wird der komplette Vererbungsbaum bis zur Root Klasse überprüft. Wird das Attribute
     * vorher gefunden, wird die Iteration abgebrochen.
     * 
     * @param string $className
     * @return bool
     */
    protected function isSimpleContent(string $className): bool
    {
        $isSimpleContent = false;
        $reflector = new ReflectionClass($className);

        $simpleContent = $reflector->getAttributes(SimpleContent::class)[0] ?? false;
        if ($simpleContent !== false) {
            $isSimpleContent = true;
        }

        while ($reflector = $reflector->getParentClass()) {
            $simpleContent = $reflector->getAttributes(SimpleContent::class)[0] ?? false;
            if ($simpleContent !== false) {
                $isSimpleContent = true;
                break;
            }
        }

        return $isSimpleContent;
    }

    /**
     * Serialisiert ein Objekt rekursiv in ein XML Element. Dabei werden die Eigenschaften des Objekts durchlaufen 
     * und die entsprechenden XML Knoten erstellt. Komplexe Typen werden als Kindknoten serialisiert, während einfache 
     * Typen als Textknoten serialisiert werden. Collections von komplexen Typen werden ebenfalls als Kindknoten serialisiert.
     * 
     * @param object $dto Das zu serialisierende Objekt
     * @param DOMElement $parent Das übergeordnete XML Element, an das die serialisierten Knoten angehängt werden
     * @param DOMDocument $dom Das DOMDocument, das für die Erstellung der XML Knoten verwendet wird
     * @return void
     */
    protected function serializeObject(object $dto, DOMElement $parent, DOMDocument $dom): void
    {
        $this->assertAllGroups($dto);
        $this->assertChoiceGroups($dto);
        $this->assertAnyConstraints($dto);
        $this->assertAnyAttributeConstraints($dto);
        $this->assertAssertions($dto);

        $reflector = new ReflectionClass($dto);
        $schema = $reflector->getAttributes(Schema::class)[0] ?? false;
        $mixed = $this->isMixedContent($reflector);

        foreach ($this->getOrderedProperties($reflector) as $property) {

            // Wert der Eigenschaft ermitteln.
            $value = $property->getValue($dto);
            if ($value === null) {
                continue;
            }

            if ($mixed && $property->getAttributes(Text::class) !== []) {
                if (!is_scalar($value)) {
                    throw new RuntimeException(sprintf(
                        'Mixed content text property "%s" must be scalar, got %s.',
                        $property->getName(),
                        get_debug_type($value),
                    ));
                }

                $parent->appendChild($dom->createTextNode(strval($value)));
                continue;
            }

            if (
                $value instanceof SplObjectStorage
                && $value->count() === 0
                && $this->getListType(null, $property) === null
            ) {
                continue;
            }

            // Wildcard-Elemente werden unverändert aus dem übergebenen DOM übernommen.
            $anyAttribute = $property->getAttributes(Any::class)[0] ?? false;
            if ($anyAttribute !== false) {
                $this->appendAnyNodes($parent, $value, $dom, $property);
                continue;
            }

            // Element Attribut ermitteln. Ist keines vorhanden, wird die 
            $elementAttribute = $property->getAttributes(Element::class)[0] ?? false;
            if ($elementAttribute === false) {
                continue;
            }

            // Name, Namespace und Wert des Elements ermitteln
            $nodeName = $this->getElementName($property, $elementAttribute);
            $nodeNamespace = $this->resolveElementNamespace($property, $elementAttribute, $schema);
            $nodeValue = $this->getElementValue($property, $dto);

            $qualifiedName = $this->getElementQualifiedName($nodeName, $nodeNamespace);

            // rekursives serialisieren von komplexen Typen als Kindknoten
            if (is_object($value) && $this->isComplexType($value::class)) {
                $child = $dom->createElementNs($nodeNamespace, $qualifiedName);
                $parent->appendChild($child);
                $this->setElementAttributes($child, $value);
                $this->applyXsiType($child, $value);
                $this->serializeObject($value, $child, $dom);
            }

            // collections ein und des selben komplexen Typen als Kindknoten serialisieren
            elseif (
                $value instanceof SplObjectStorage
                && $elementAttribute->newInstance()->maxOccurs > 1
                && $this->getListType(null, $property) === null
            ) {
                foreach ($value as $instance) {
                    if ($this->isComplexType($instance::class)) {
                        $child = $dom->createElementNs($nodeNamespace, $qualifiedName);
                        $parent->appendChild($child);
                        $this->setElementAttributes($child, $instance);
                        $this->applyXsiType($child, $instance);
                        $this->serializeObject($instance, $child, $dom);
                    } else {
                        $instanceValue = '';
                        if ($instance instanceof ValueableInterface) {
                            $instanceValue = $this->normalizeWhitespace(
                                $instance->getValue(),
                                $instance::class,
                                $property,
                            );
                            $this->assertEnumerationValue($instance::class, $instanceValue);
                            $this->assertPatternValues($instance::class, $instanceValue);
                            $this->assertStringLength($instance::class, $instanceValue);
                            $this->assertDecimalConstraints($instance::class, $instanceValue, $property);

                            if ($instanceValue instanceof DateTimeInterface) {
                                $instanceValue = $this->formatXmlSimpleValue(
                                    $instanceValue,
                                    $this->getSimpleTypeBase($instance::class),
                                );
                            }
                        } elseif ($instance instanceof DateTimeInterface) {
                            $instanceValue = $this->formatXmlSimpleValue(
                                $instance,
                                $elementAttribute->newInstance()->type,
                            );
                        }

                        $child = $dom->createElementNs($nodeNamespace, $qualifiedName);
                        $child->appendChild($dom->createTextNode(strval($instanceValue)));

                        $child = $this->setElementAttributes($child, $instance);
                        $this->applyXsiType($child, $instance);
                        $parent->appendChild($child);
                    }
                }
            }

            // Simple Type als Textknoten serialisieren
            else {
                $child = $dom->createElementNs($nodeNamespace, $qualifiedName);
                $child->appendChild($dom->createTextNode(strval($nodeValue)));
                $child = $this->setElementAttributes($child, $value);
                $this->applyXsiType($child, $value);
                $parent->appendChild($child);
            }
        }
    }

    /**
     * Hängt die DOM Knoten einer #[Any] Eigenschaft an das übergeordnete Element an.
     */
    protected function appendAnyNodes(
        DOMElement $parent,
        mixed $value,
        DOMDocument $dom,
        ReflectionProperty $property,
    ): void {
        foreach ($this->normalizeAnyNodes($value, $property->getName()) as $node) {
            $copy = $node->ownerDocument === null || $node->ownerDocument === $dom
                ? $node->cloneNode(true)
                : $dom->importNode($node, true);

            if (!$copy instanceof DOMNode) {
                throw new RuntimeException(sprintf(
                    'Unable to import wildcard node for property "%s".',
                    $property->getName(),
                ));
            }

            $parent->appendChild($copy);
        }
    }

    /**
     * Setzt die Attribute eines XML Elements basierend auf den Attributen der übergebenen Klasse. Es werden 
     * alle Eigenschaften der Klasse durchlaufen, die das Attribut Attribute besitzen. Für jedes gefundene Attribut 
     * wird der Wert ermittelt und als Attribut am XML Element gesetzt. Es werden nur Attribute gesetzt, deren Wert 
     * nicht null ist.
     * 
     * @param DOMElement $element Das XML Element, an das die Attribute angehängt werden
     * @param mixed $reference Das Objekt, dessen Attribute ausgelesen und am XML Element gesetzt werden
     * @return DOMElement
     */
    protected function setElementAttributes(DOMElement $element, mixed $reference): DOMElement
    {
        if (!is_object($reference)) {
            return $element;
        }

        $explicitAttributes = [];
        $elementAttributes = $this->getElementAttributes($reference::class);
        foreach ($elementAttributes as $attribute) {
            $attributeAttribute = $attribute->getAttributes(Attribute::class)[0]->newInstance();
            $attributeValue = $attribute->getValue($reference);

            if ($attributeValue !== null) {
                $attributeValue = $this->normalizeWhitespace($attributeValue, null, $attribute);
                $this->assertDecimalConstraints(null, $attributeValue, $attribute);

                if ($attributeValue instanceof DateTimeInterface) {
                    $attributeValue = $this->formatXmlSimpleValue($attributeValue, $attributeAttribute->type);
                }

                $attributeName = $attributeAttribute->name ?? $attribute->getName();
                $element->setAttribute($attributeName, strval($attributeValue));
                $explicitAttributes[$attributeName] = true;
            }
        }

        $this->assertAnyAttributeConstraints($reference);

        foreach ($this->getWildcardProperties($reference::class, AnyAttribute::class) as $property) {
            $value = $property->getValue($reference);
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

            foreach ($value as $name => $attributeValue) {
                if (!is_string($name)) {
                    throw new RuntimeException(sprintf(
                        'Wildcard attribute property "%s" must use string keys, got %s.',
                        $property->getName(),
                        get_debug_type($name),
                    ));
                }

                [$namespace, $localName] = $this->parseClarkAttributeName($name);

                // Explizit deklarierte Attribute haben Vorrang vor Wildcard-Duplikaten.
                if ($namespace === '' && isset($explicitAttributes[$localName])) {
                    continue;
                }

                if ($attributeValue === null) {
                    continue;
                }

                if ($attributeValue instanceof BackedEnum) {
                    $attributeValue = $attributeValue->value;
                }

                if (!is_scalar($attributeValue)) {
                    throw new RuntimeException(sprintf(
                        'Wildcard attribute "%s" must have a scalar value, got %s.',
                        $name,
                        get_debug_type($attributeValue),
                    ));
                }

                $stringValue = is_bool($attributeValue)
                    ? ($attributeValue ? 'true' : 'false')
                    : strval($attributeValue);

                if ($namespace === '') {
                    $element->setAttribute($localName, $stringValue);
                    $explicitAttributes[$localName] = true;
                    continue;
                }

                $prefix = $this->resolvePrefix($namespace, $localName);
                $element->setAttributeNS($namespace, $prefix . ':' . $localName, $stringValue);
            }
        }

        return $element;
    }

    /**
     * Setzt den Fully Qualified Class Name (FQCN) der anzuwendenden Namespace Enumeration
     * 
     * @param string $namespaces
     * @return void
     */
    public function setNamespaces(string $namespaces): void
    {
        $this->namespaces = $namespaces;
        $this->namespaceMapping = [];
    }

    /**
     * Setzt eine explizite Zuordnung von Namespace URI zu XML Prefix.
     *
     * Die Einträge werden bei der Konfiguration validiert und haben Vorrang vor
     * Prefixen, die aus der Namespace Enumeration abgeleitet werden. Die Prefixe
     * werden unverändert (inklusive Groß-/Kleinschreibung) verwendet.
     *
     * @param array<array-key, mixed> $uriToPrefix Namespace URI zu XML Prefix
     * @return void
     *
     * @throws InvalidArgumentException Bei ungültigen, leeren, reservierten oder doppelten Prefixen.
     */
    public function setNamespacePrefixes(array $uriToPrefix): void
    {
        $prefixToUri = [];

        foreach ($uriToPrefix as $uri => $prefix) {
            if (is_string($uri) === false || $uri === '') {
                throw new InvalidArgumentException(sprintf(
                    'Namespace URI keys must be non-empty strings, got "%s".',
                    strval($uri),
                ));
            }

            if (is_string($prefix) === false || $prefix === '') {
                throw new InvalidArgumentException(sprintf(
                    'Namespace prefix for namespace "%s" must be a non-empty string.',
                    $uri,
                ));
            }

            if ($this->isValidPrefix($prefix) === false) {
                throw new InvalidArgumentException(sprintf(
                    'Invalid XML namespace prefix "%s" for namespace "%s".',
                    $prefix,
                    $uri,
                ));
            }

            if (strtolower($prefix) === self::XSI_PREFIX && $uri !== self::XSI_NAMESPACE) {
                throw new InvalidArgumentException(sprintf(
                    'The XML namespace prefix "%s" is reserved for namespace "%s".',
                    self::XSI_PREFIX,
                    self::XSI_NAMESPACE,
                ));
            }

            if ($uri === self::XSI_NAMESPACE && strtolower($prefix) !== self::XSI_PREFIX) {
                throw new InvalidArgumentException(sprintf(
                    'Namespace "%s" must use the reserved prefix "%s".',
                    self::XSI_NAMESPACE,
                    self::XSI_PREFIX,
                ));
            }

            if (isset($prefixToUri[$prefix]) && $prefixToUri[$prefix] !== $uri) {
                throw new InvalidArgumentException(sprintf(
                    'Duplicate XML namespace prefix "%s" for namespaces "%s" and "%s".',
                    $prefix,
                    $prefixToUri[$prefix],
                    $uri,
                ));
            }

            $prefixToUri[$prefix] = $uri;
        }

        $this->namespacePrefixes = $uriToPrefix;
        $this->namespaceMapping = [];
    }

    /**
     * Liefert die explizit konfigurierte Zuordnung von Namespace URI zu XML Prefix.
     *
     * @return array<string, string>
     */
    public function getNamespacePrefixes(): array
    {
        return $this->namespacePrefixes;
    }

    /**
     * Steuert, ob für Kindelemente die im Element-Attribut deklarierten Namespaces den Vorrang
     * vor der Schema targetNamespace der Klasse haben.
     *
     * @param bool $usePropertyNamespaces
     * @return void
     */
    public function setUsePropertyNamespaces(bool $usePropertyNamespaces): void
    {
        $this->usePropertyNamespaces = $usePropertyNamespaces;
    }
}