# Complex Types (XSD <-> PHP)

Complex types are defined with `xs:complexType`. In this library, they are typically annotated with `#[ComplexType]` and have properties annotated with `#[Element]` and ordered with `#[Sequence]`.

## Basic Complex Type

**XSD:**
```xml
<xs:complexType name="PartyType">
  <xs:sequence>
    <xs:element name="PartyName" type="xs:string" minOccurs="1"/>
    <xs:element name="PartyRole" type="xs:string" minOccurs="0"/>
  </xs:sequence>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'PartyType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
final readonly class PartyType
{
    public function __construct(
        #[Xsd\Element(name: 'PartyName', type: NameType::class)]
        #[Xsd\Sequence(position: 1)]
        public NameType $partyName,

        #[Xsd\Element(name: 'PartyRole', type: CodeType::class, minOccurs: 0)]
        #[Xsd\Sequence(position: 2)]
        public ?CodeType $partyRole = null,
    ) {}
}
```

### `#[ComplexType]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `abstract` | `@abstract` | Abstract type |
| `block` | `@block` | Blocked derivation types |
| `final` | `@final` | Final derivation types |
| `id` | `@id` | Unique ID |
| `mixed` | `@mixed` | Mixed content (deprecated, use `#[MixedContent]`) |
| `name` | `@name` | Type name |

Targets: `TARGET_CLASS`

## Element

**XSD:**
```xml
<xs:element name="ID" type="cbc:IDType" minOccurs="1" maxOccurs="1"/>
```

**PHP:**
```php
#[Xsd\Element(name: 'ID', type: IdType::class, namespace: Namespaces::CBC)]
#[Xsd\Sequence(position: 1)]
public IdType $id,
```

### `#[Element]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `abstract` | `@abstract` | Abstract element |
| `block` | `@block` | Blocked substitution/derivation |
| `default` | `@default` | Default value |
| `final` | `@final` | Final derivation |
| `id` | `@id` | Unique ID |
| `maxOccurs` | `@maxOccurs` | Maximum occurrences |
| `minOccurs` | `@minOccurs` | Minimum occurrences |
| `name` | `@name` | Element name (overrides property name) |
| `namespace` | - | Namespace (can be BackedEnum or string) |
| `nillable` | `@nillable` | Nillable |
| `ref` | `@ref` | Element reference |
| `type` | `@type` | Element type |

Targets: `TARGET_PROPERTY`

## Any (Wildcards)

`#[Any]` maps `xs:any` and lets a property carry DOM nodes from other namespaces. Wildcard properties do not use `#[Element]`; the element names come from the supplied DOM nodes. They still use `#[Sequence]` so the serializer knows where to place them.

**XSD:**
```xml
<xs:complexType name="EnvelopeType">
  <xs:sequence>
    <xs:element name="ID" type="xs:string"/>
    <xs:any namespace="##other" processContents="lax" minOccurs="0" maxOccurs="10"/>
  </xs:sequence>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'EnvelopeType')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
final readonly class EnvelopeType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::CBC, name: 'ID', type: IdType::class)]
        #[Xsd\Sequence(position: 1)]
        public IdType $id,

        #[Xsd\Any(
            namespace: [Namespaces::CBC, Namespaces::CAC],
            processContents: Xsd\ProcessContentsType::LAX,
            minOccurs: 0,
            maxOccurs: 10,
        )]
        #[Xsd\Sequence(position: 2)]
        public array $extensions,
    ) {}
}
```

The property value may be a single `DOMNode`/`DOMElement` or a collection (`array` or `SplObjectStorage`) of them:

```php
$document = new DOMDocument();
$extension = $document->createElementNS('urn:example:commonbasic', 'cbc:Custom');
$extension->textContent = 'value';

$envelope = new EnvelopeType($id, [$extension]);
```

### `#[Any]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `id` | `@id` | Unique ID |
| `namespace` | `@namespace` | Namespace constraint: `##any`, `##other`, `##local`, `##targetNamespace`, URI(s), or enum(s); `null` means `##any` |
| `processContents` | `@processContents` | `skip`, `lax`, or `strict` |
| `maxOccurs` | `@maxOccurs` | Maximum number of wildcard nodes (default 1) |
| `minOccurs` | `@minOccurs` | Minimum number of wildcard nodes (default 1) |

Targets: `TARGET_PROPERTY`

### Wildcard Namespace Constraints

`MMNewmedia\Xsd\WildcardNamespaceType` provides the XSD constraint tokens:

| Case | XSD value | Behavior |
| --- | --- | --- |
| `ANY` | `##any` | Any namespace, including unqualified nodes |
| `OTHER` | `##other` | Any non-empty namespace other than the target namespace |
| `LOCAL` | `##local` | Unqualified nodes only |
| `TARGET` | `##targetNamespace` | The target namespace from the class's `#[Schema]` only |

Explicit namespace URIs can be mixed with the tokens. `MMNewmedia\Xsd\ProcessContentsType` provides `SKIP`, `LAX`, and `STRICT`; `processContents` is declarative metadata until XML deserialization is implemented.

While serializing, the XML serializer:

- imports nodes from other documents with `importNode()`;
- emits nodes at the property's sequence position;
- declares the namespaces used by wildcard nodes on the root element;
- validates `minOccurs`, `maxOccurs`, and the namespace constraint, throwing a `RuntimeException` on violation.

`JsonDtoSerializer` skips `#[Any]` properties, because XSD wildcards have no natural JSON equivalent.

## Sequence

Use `#[Sequence]` to control element order as in XSD sequences.

**PHP:**
```php
#[Xsd\Element(name: 'Note', type: NoteType::class, maxOccurs: 99)]
#[Xsd\Sequence(position: 2)]
public SplObjectStorage $note,
```

### `#[Sequence]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `position` | - | Order position in sequence |

Targets: `TARGET_PROPERTY`

## Choice

Use `#[Choice]` on every alternative property of an `xs:choice` group. Properties sharing the same `group` are mutually exclusive: by default (`minOccurs: 1`, `maxOccurs: 1`) exactly one must be set. With `minOccurs: 0`, no alternative has to be set.

**XSD:**
```xml
<xs:complexType name="PaymentType">
  <xs:choice>
    <xs:element name="BankCard" type="xs:string"/>
    <xs:element name="DirectDebit" type="xs:string"/>
  </xs:choice>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'PaymentType')]
final readonly class PaymentType
{
    public function __construct(
        #[Xsd\Element(name: 'BankCard', type: 'xsd:string')]
        #[Xsd\Choice(group: 'payment')]
        public ?string $bankCard = null,

        #[Xsd\Element(name: 'DirectDebit', type: 'xsd:string')]
        #[Xsd\Choice(group: 'payment')]
        public ?string $directDebit = null,
    ) {}
}
```

### `#[Choice]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `group` | - | Identifier of the mutually exclusive group |
| `id` | `@id` | Unique ID |
| `maxOccurs` | `@maxOccurs` | Maximum number of selected alternatives (default 1) |
| `minOccurs` | `@minOccurs` | Minimum number of selected alternatives (default 1) |

Targets: `TARGET_PROPERTY`

> Both serializers validate choice groups while serializing; `JsonDtoSerializer` also validates after deserialization. Violations throw a `RuntimeException`. Nested choices and sequences inside a choice are not supported yet.

## All

`#[All]` maps `xs:all`: members may appear in any order and each occurs at most once. Declare it on the class and annotate every member with `#[Element]`. `#[Sequence]` is ignored for these properties; XML output follows declaration order.

**XSD:**
```xml
<xs:complexType name="AddressType">
  <xs:all>
    <xs:element name="Street" type="xs:string"/>
    <xs:element name="Zip" type="xs:string" minOccurs="0"/>
    <xs:element name="City" type="xs:string"/>
  </xs:all>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'AddressType')]
#[Xsd\All]
final readonly class AddressType
{
    public function __construct(
        #[Xsd\Element(name: 'Street', type: 'xsd:string')]
        public string $street,

        #[Xsd\Element(name: 'Zip', type: 'xsd:string', minOccurs: 0)]
        public ?string $zip = null,

        #[Xsd\Element(name: 'City', type: 'xsd:string')]
        public string $city,
    ) {}
}
```

### `#[All]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `id` | `@id` | Unique ID |
| `maxOccurs` | `@maxOccurs` | Maximum group occurrences (default 1) |
| `minOccurs` | `@minOccurs` | Minimum group occurrences (default 1) |

Targets: `TARGET_CLASS`

> XSD 1.0 restricts the group and its members to `minOccurs`/`maxOccurs` `0` or `1`. Larger values throw a `RuntimeException`. Both serializers validate occurrences during serialization, and `JsonDtoSerializer` validates again after deserialization. An optional group (`minOccurs: 0`) may be completely empty; as soon as one member is present, required members must be present too.

## Mixed Content

`#[MixedContent]` maps `xs:complexType mixed="true"`. Use the property-level `#[Text]` marker to declare which properties carry character data. `#[Sequence]` positions place the text nodes among the child elements.

**XSD:**
```xml
<xs:complexType name="ParagraphType" mixed="true">
  <xs:sequence>
    <xs:element name="Bold" type="xs:string" minOccurs="0"/>
  </xs:sequence>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'ParagraphType')]
#[Xsd\MixedContent]
final readonly class ParagraphType
{
    public function __construct(
        #[Xsd\Text]
        #[Xsd\Sequence(position: 1)]
        public ?string $leadText = null,

        #[Xsd\Element(name: 'Bold', type: 'xsd:string')]
        #[Xsd\Sequence(position: 2)]
        public ?string $bold = null,

        #[Xsd\Text]
        #[Xsd\Sequence(position: 3)]
        public ?string $tailText = null,
    ) {}
}
```

With `leadText: 'Hello '`, `bold: 'world'`, and `tailText: '!'`, `XmlDtoSerializer` produces:

```xml
<Paragraph>Hello <Bold>world</Bold>!</Paragraph>
```

### `#[MixedContent]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@mixed` | Whether mixed content is allowed (default `true`) |

Targets: `TARGET_CLASS`

### `#[Text]`

`#[Text]` marks a property as character content. It has no properties and targets `TARGET_PROPERTY`. Null values are skipped.

> `#[MixedContent]` takes precedence over `ComplexType::$mixed`. `#[MixedContent(value: false)]` disables mixed content even when `ComplexType::$mixed` is `true`. The legacy `ComplexType::$mixed` property is deprecated but still honored when `#[MixedContent]` is absent. `JsonDtoSerializer` skips `#[Text]` properties; XML deserialization remains out of scope while `xmlToDto()` is a stub.

## XsiType

`#[XsiType]` emits `xsi:type` on the element that holds an instance of the annotated class. This is useful for BiPRO-style complex-type inheritance, where an element is declared with a base type but carries a derived instance.

**XSD:**
```xml
<xs:complexType name="CT_BaseParty" abstract="true"/>
<xs:complexType name="CT_Anspruchsteller">
  <xs:complexContent>
    <xs:extension base="CT_BaseParty"/>
  </xs:complexContent>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'CT_BaseParty')]
#[Xsd\Schema(targetNamespace: Namespaces::BASIS)]
abstract class BaseParty {
}

#[Xsd\ComplexType(name: 'CT_Anspruchsteller')]
#[Xsd\Schema(targetNamespace: Namespaces::CLAIM)]
#[Xsd\XsiType]
final readonly class Anspruchsteller extends BaseParty {
    // derived properties ...
}

#[Xsd\ComplexType(name: 'ClaimType')]
#[Xsd\Schema(targetNamespace: Namespaces::INV)]
final readonly class ClaimType
{
    public function __construct(
        #[Xsd\Element(namespace: Namespaces::BASIS, name: 'Party', type: BaseParty::class)]
        #[Xsd\Sequence(position: 1)]
        public BaseParty $party,
    ) {}
}
```

Serializing with an `Anspruchsteller` instance produces:

```xml
<basis:Party xsi:type="claim:CT_Anspruchsteller">...</basis:Party>
```

### `#[XsiType]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `name` | - | Local part of the type QName; defaults to `ComplexType::$name` |
| `namespace` | - | Type namespace URI (enum or string); defaults to `Schema::$targetNamespace` |

Targets: `TARGET_CLASS`

> The type prefix is derived from the configured namespace map. The `xsi` prefix is reserved for `http://www.w3.org/2001/XMLSchema-instance`; both the XSI namespace and the type namespace are declared on the root element. A missing name, namespace, or prefix throws an exception. Classes without `#[XsiType]` keep their current output unchanged, and `JsonDtoSerializer` is unaffected. The root element itself may also carry `xsi:type`. Mapping `xsi:type` back to a class during XML deserialization is not supported while `xmlToDto()` is a stub.

## Assertions

`#[Assertion]` maps the purpose of `xs:assert` from XSD 1.1: a repeatable, class-level constraint that may refer to more than one property. Instead of an XPath expression, an assertion is a PHP class implementing `AssertionInterface`.

**XSD:**
```xml
<xs:complexType name="InvoiceType">
  <xs:sequence>...</xs:sequence>
  <xs:assert test="NetAmount &lt;= GrossAmount"/>
</xs:complexType>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\ComplexType(name: 'InvoiceType')]
#[Xsd\Assertion(
    assertion: AmountAssertion::class,
    message: 'netAmount must not exceed grossAmount.',
)]
#[Xsd\Assertion(
    assertion: CurrencyAssertion::class,
    message: 'currency must be EUR or USD.',
)]
final readonly class Invoice
{
    public function __construct(
        #[Xsd\Element(name: 'NetAmount', type: 'xsd:decimal')]
        #[Xsd\Sequence(position: 1)]
        public float $netAmount,

        #[Xsd\Element(name: 'GrossAmount', type: 'xsd:decimal')]
        #[Xsd\Sequence(position: 2)]
        public float $grossAmount,

        #[Xsd\Element(name: 'Currency', type: 'xsd:string')]
        #[Xsd\Sequence(position: 3)]
        public string $currency,
    ) {}
}

final readonly class AmountAssertion implements Xsd\AssertionInterface
{
    public static function check(object $dto): bool
    {
        return $dto instanceof Invoice
            && $dto->netAmount <= $dto->grossAmount;
    }
}
```

### `#[Assertion]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `assertion` | - | `class-string<AssertionInterface>` with a public static `check()` method |
| `message` | - | Optional message used verbatim when the assertion fails |
| `id` | - | Optional identifier for tooling and documentation |

Targets: `TARGET_CLASS | IS_REPEATABLE`

### Inheritance and Failure Behavior

- Assertions declared on parent classes apply to derived classes. A child class may add assertions but cannot remove or override inherited ones.
- Parent-class assertions are evaluated before child-class assertions; within one class, declaration order applies.
- All assertions are combined with AND semantics. Evaluation stops at the first failure.
- A failed assertion throws a `RuntimeException`. A declared `message` is used verbatim; otherwise the exception names the failed assertion and the DTO class.
- An assertion class that does not exist, does not implement `AssertionInterface`, or does not provide a public static `check()` method throws a clear `RuntimeException`.

Assertions are checked before XML serialization, before JSON serialization, and after JSON deserialization once the object has been constructed. Root objects and nested complex objects are both validated. Assertions are pure checks and must not mutate the DTO.

> This feature emulates the purpose of XSD 1.1 assertions, not their syntax. There is no XPath or XPath 2.0 evaluation, no expression-language dependency, and no property-level assertion. It does not replace schema validation and does not affect enumeration, pattern, length, decimal, whitespace, list, union, choice, or wildcard validation.

## Collections

Collections of elements are represented with `SplObjectStorage`:

```php
#[Xsd\Element(name: 'Note', type: NoteType::class, maxOccurs: 99)]
#[Xsd\Sequence(position: 1)]
public SplObjectStorage $notes,
```

## Notes

- With `XmlDtoSerializer`, child elements inherit the enclosing complex type's `targetNamespace` from `#[Schema]` by default. Use `setUsePropertyNamespaces(true)` for models where element namespaces are declared per-property (UBL style).
- Sequence ordering is handled by `SequenceHeap` in `src/Data/`.
