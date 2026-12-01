# Union Types (XSD <-> PHP)

`xs:union` defines a simple type whose value is valid when it matches the lexical space of at least one member type. The first matching member determines the selected value type, following XSD first-match semantics.

## UnionType

**XSD:**
```xml
<xs:simpleType name="CodeOrNumber">
  <xs:union memberTypes="CodeType xs:int"/>
</xs:simpleType>
```

**PHP:**
```php
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'CodeOrNumber')]
#[Xsd\UnionType(memberTypes: [CodeType::class, 'xsd:int'])]
final class CodeOrNumber implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[UnionType]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `id` | `@id` | Unique ID |
| `memberTypes` | `@memberTypes` | Ordered list of member types: DTO class-strings or built-in `xsd:*` types |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

## Class-Level Usage

Declare `#[UnionType]` on a `ValueableInterface` class. The value is stored via `getValue()`/`setValue()`:

```php
#[Xsd\SimpleType(name: 'CodeOrNumber')]
#[Xsd\UnionType(memberTypes: [CodeType::class, 'xsd:int'])]
final class CodeOrNumber implements ValueableInterface
{
    use ValueableTrait;
}

$value = new CodeOrNumber();
$value->setValue('ABC');
```

## Property-Level Usage

Declare `#[UnionType]` directly on an `#[Element]` property:

```php
#[Xsd\Element(namespace: Namespaces::CBC, name: 'Value', type: 'xsd:string')]
#[Xsd\UnionType(memberTypes: [CodeType::class, 'xsd:int'])]
#[Xsd\Sequence(position: 1)]
public string|int $value,
```

A property-level `#[UnionType]` takes precedence over a class-level declaration for that property.

## Member Types

`memberTypes` may contain:

- simple-type DTO class-strings implementing `ValueableInterface`; the existing enumeration, pattern, length, and decimal validators are applied to the value
- built-in XSD types where a lexical check and coercion exists: `xsd:string`, `xsd:boolean`, `xsd:decimal`, `xsd:float`, `xsd:double`, `xsd:date`, `xsd:dateTime`, and the integer types (`xsd:int`, `xsd:integer`, `xsd:long`, `xsd:short`, `xsd:byte`, their unsigned variants, and the sign-constrained integer types)

An empty `memberTypes` list is a configuration error. Unsupported or unresolvable member types throw a `RuntimeException`.

## Matching

Members are evaluated in declaration order. The first member whose constraints accept the value wins. If no member matches, a `RuntimeException` is thrown:

```
Value 'abc' does not match any member type of union (CodeType, xsd:int).
```

Because matching is silent, the exception does not report which member was attempted last.

## Serialization

### XML

The selected value is emitted as a lexical string, like other simple content. The union type name is metadata only and does not produce an XML attribute.

```xml
<Value>ABC</Value>   <!-- matches CodeType first -->
<Value>4711</Value>  <!-- CodeType fails, xsd:int matches -->
```

### JSON

The selected value is emitted as a scalar, preserving the PHP type of the first matching member:

```json
{"Value":"ABC"}
{"Value":4711}
```

A DTO member such as `CodeType` selects a string, while `xsd:int` selects an integer.

## Deserialization

JSON deserialization re-validates the incoming scalar against the member types and coerces it to the first matching type. For example, `"4711"` becomes the integer `4711` when `xsd:int` is the first matching member.

XML deserialization is currently out of scope because `XmlDtoSerializer::xmlToDto()` is still a stub.

## Non-Goals

- Union members that are themselves `#[ListType]` or `#[UnionType]` types.
- Anonymous inline simple types inside a union declaration; only `memberTypes` is supported.
- Reporting which member matched.
- `xs:union` deserialization on the XML path.
