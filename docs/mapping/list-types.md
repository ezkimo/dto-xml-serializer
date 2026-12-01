# List Types (XSD <-> PHP)

`xs:list` defines a simple type whose value is a whitespace-separated sequence of items with a common item type. In this library, lists are declared with `#[ListType]` and can be attached to a `ValueableInterface` class or directly to an element property.

## ListType

**XSD:**
```xml
<xs:simpleType name="CodeListType">
  <xs:list itemType="CodeType"/>
</xs:simpleType>
```

**PHP:**
```php
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'CodeListType')]
#[Xsd\ListType(itemType: CodeType::class)]
final class CodeListType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[ListType]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `id` | `@id` | Unique ID |
| `itemType` | `@itemType` | Item simple type: a DTO class-string or a built-in `xsd:*` type |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

The attribute is named `ListType` because `list` is a reserved keyword in PHP.

## Class-Level Usage

Declare `#[ListType]` on a `ValueableInterface` class. The item collection is stored via `getValue()`/`setValue()`:

```php
#[Xsd\SimpleType(name: 'CodeListType')]
#[Xsd\ListType(itemType: CodeType::class)]
final class CodeListType implements ValueableInterface
{
    use ValueableTrait;
}

$codes = new CodeListType();
$codes->setValue([$codeA, $codeB, $codeC]);
```

## Property-Level Usage

Declare `#[ListType]` directly on an `#[Element]` property that holds an array:

```php
/**
 * @var list<CodeType>
 */
#[Xsd\Element(namespace: Namespaces::CBC, name: 'Codes', type: CodeType::class)]
#[Xsd\ListType(itemType: CodeType::class)]
#[Xsd\Sequence(position: 1)]
public array $codes,
```

A property-level `#[ListType]` takes precedence over a class-level declaration for that property.

## Item Types

`itemType` may be:

- a simple-type DTO class-string implementing `ValueableInterface`; the existing enumeration, pattern, length, and decimal validators are applied to every item
- a built-in XSD type such as `xsd:string`, `xsd:int`, `xsd:decimal`, `xsd:boolean`, `xsd:date`, or `xsd:dateTime`

An unresolvable or unsupported item type throws a `RuntimeException`.

For an item DTO, the item value is taken from `getValue()`. For `BackedEnum` items, the backed value is used.

## Serialization

### XML

Items are emitted in the XSD lexical form: a single space separates the items and each item is whitespace-collapsed.

```xml
<Codes>CODE_A CODE_B CODE_C</Codes>
```

An empty list is emitted as an empty element:

```xml
<Codes/>
```

### JSON

Lists are emitted as a JSON array of item values:

```json
{"Codes":["CODE_A","CODE_B","CODE_C"]}
```

The JSON representation does not collapse item whitespace; whitespace normalization belongs to the XML lexical form and to explicitly declared `#[Whitespace]` facets.

## Deserialization

JSON deserialization accepts a JSON array, validates every item against `itemType`, and reconstructs the item collection. DTO item types are reconstructed as DTO instances, enum item types as enum cases, and built-in item types as their PHP scalar equivalents (for example `int` for `xsd:int`).

XML deserialization is currently out of scope because `XmlDtoSerializer::xmlToDto()` is still a stub.

## Validation

Every item is validated before serialization and after JSON deserialization. If an item violates its item type constraints, a `RuntimeException` is thrown:

```
Value 'abc' does not match pattern '^[A-Z]{3}$'.
```

## Non-Goals

- `length`, `minLength`, and `maxLength` counting list items; these remain character-length facets.
- Anonymous inline item types; only the `itemType` form is supported.
- Mixed item types.
- XML deserialization of list values.
