# Simple Types (XSD <-> PHP)

Simple types in XSD are defined with `xs:simpleType`. In this library, they are typically modeled as classes implementing `ValueableInterface` (via `ValueableTrait`).

## SimpleType

**XSD:**
```xml
<xs:simpleType name="PostalCodeType">
  <xs:restriction base="xs:string">
    <xs:pattern value="[A-Z]{2}[0-9]{4}"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

#[Xsd\SimpleType(name: 'PostalCodeType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Pattern(value: '[A-Z]{2}[0-9]{4}')]
final class PostalCodeType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[SimpleType]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `name` | `@name` | Name of the simple type (for named types) |
| `id` | `@id` | Unique ID |
| `final` | `@final` | Derivation control (`#all`, `#restriction`, etc.) |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

## Restriction

**XSD:**
```xml
<xs:restriction base="xs:string">
  ...
</xs:restriction>
```

**PHP:**
```php
#[Xsd\Restriction(base: 'xsd:string')]
final class StringRestrictedType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[Restriction]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `base` | `@base` | QName of the base type (e.g. `xsd:string`, `xs:decimal`) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

## Enumeration

Enumerations are facets of `xsd:restriction`. Use `#[Enumeration]` with a PHP `BackedEnum` as the single source of truth.

**XSD:**
```xml
<xs:simpleType name="CurrencyCodeType">
  <xs:restriction base="xs:string">
    <xs:enumeration value="EUR"/>
    <xs:enumeration value="USD"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
use MMNewmedia\Model\ValueableInterface;
use MMNewmedia\Model\ValueableTrait;
use MMNewmedia\Xsd;

enum CurrencyCode: string
{
    case EUR = 'EUR';
    case USD = 'USD';
}

#[Xsd\SimpleType(name: 'CurrencyCodeType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Enumeration(enum: CurrencyCode::class)]
final class CurrencyCodeType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[Enumeration]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `enum` | - | Class-string of a `BackedEnum` (source of truth) |
| `name` | (on simpleType) | Optional name of the simple type |
| `base` | (on restriction) | Base type, defaults to `xsd:string` |
| `validate` | - | Enable/disable runtime validation (default `true`) |

## Pattern

Patterns constrain values with regular expressions. Multiple patterns are allowed via repeated attributes.

**XSD:**
```xml
<xs:simpleType name="Code3Type">
  <xs:restriction base="xs:string">
    <xs:pattern value="^[A-Z]{3}$"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'Code3Type')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Pattern(value: '^[A-Z]{3}$')]
final class Code3Type implements ValueableInterface
{
    use ValueableTrait;
}
```

### Multiple Patterns

**XSD:**
```xml
<xs:restriction base="xs:string">
  <xs:pattern value="^[A-Z]{3}$"/>
  <xs:pattern value="^[^0-9]+$"/>
</xs:restriction>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'CodeType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Pattern(value: '^[A-Z]{3}$')]
#[Xsd\Pattern(value: '^[^0-9]+$')]
final class CodeType implements ValueableInterface
{
    use ValueableTrait;
}
```

> **Note:** As defined by the XSD specification, multiple pattern facets of a restriction are combined with AND. A value has to match every declared pattern.

### `#[Pattern]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Regular expression pattern (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY \| Attribute::IS_REPEATABLE`

## MinLength

Minimum number of characters for a string value.

**XSD:**
```xml
<xs:simpleType name="NameType">
  <xs:restriction base="xs:string">
    <xs:minLength value="1"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'NameType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\MinLength(1)]
final class NameType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[MinLength]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Minimum number of characters (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

## MaxLength

Maximum number of characters for a string value.

**XSD:**
```xml
<xs:simpleType name="NameType">
  <xs:restriction base="xs:string">
    <xs:maxLength value="35"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'NameType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\MaxLength(35)]
final class NameType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[MaxLength]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Maximum number of characters (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

Both facets can be combined on the same type:

```php
#[Xsd\SimpleType(name: 'NameType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\MinLength(1)]
#[Xsd\MaxLength(35)]
final class NameType implements ValueableInterface
{
    use ValueableTrait;
}
```

## Whitespace

Controls whitespace normalization for string values. The facet is applied before every other validator and before serialization.

**XSD:**
```xml
<xs:simpleType name="NameType">
  <xs:restriction base="xs:string">
    <xs:whitespace value="collapse"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'NameType')]
#[Xsd\Restriction(base: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
final class NameType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[Whitespace]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Whitespace mode (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

The `WhitespaceType` enum provides the XSD modes:

| Case | XSD value | Behavior |
| --- | --- | --- |
| `PRESERVE` | `preserve` | Keep the value unchanged |
| `REPLACE` | `replace` | Replace tab, line feed, and carriage return with a space |
| `COLLAPSE` | `collapse` | Apply `replace`, collapse consecutive spaces, and trim leading/trailing spaces |

Only `#x9`, `#xA`, `#xD`, and literal spaces are affected. Other Unicode whitespace is preserved.

Whitespace can also be declared on an element or attribute property:

```php
#[Xsd\Element(namespace: Namespaces::CBC, name: 'Name', type: 'xsd:string')]
#[Xsd\Whitespace(Xsd\WhitespaceType::COLLAPSE)]
public string $name;
```

A property-level declaration overrides the class-level declaration. Inherited declarations use the strictest mode: `COLLAPSE` > `REPLACE` > `PRESERVE`.

## FractionDigits

Maximum number of digits in the fractional part of a decimal value.

**XSD:**
```xml
<xs:simpleType name="AmountType">
  <xs:restriction base="xs:decimal">
    <xs:fractionDigits value="2"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'AmountType')]
#[Xsd\Restriction(base: 'xsd:decimal')]
#[Xsd\FractionDigits(2)]
final class AmountType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[FractionDigits]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Maximum number of fractional digits (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

Trailing zeros do not increase the number of fractional digits: `1.2300` satisfies `fractionDigits=2`, while `1.234` and `0.001` do not.

## MaxInclusive

Maximum allowed value, including the bound itself.

**XSD:**
```xml
<xs:simpleType name="AmountType">
  <xs:restriction base="xs:decimal">
    <xs:maxInclusive value="999999.99"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'AmountType')]
#[Xsd\Restriction(base: 'xsd:decimal')]
#[Xsd\MaxInclusive('999999.99')]
final class AmountType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[MaxInclusive]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Maximum allowed value (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

The value can be passed as `int`, `float`, or `string`. Use a string for exact decimal precision:

```php
#[Xsd\MaxInclusive('9007199254740993')]
```

## MaxExclusive

Maximum allowed value, excluding the bound itself.

**XSD:**
```xml
<xs:simpleType name="AmountType">
  <xs:restriction base="xs:decimal">
    <xs:maxExclusive value="1000000"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'AmountType')]
#[Xsd\Restriction(base: 'xsd:decimal')]
#[Xsd\MaxExclusive('1000000')]
final class AmountType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[MaxExclusive]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Maximum allowed value, exclusive (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

Like `MaxInclusive`, the value can be passed as `int`, `float`, or `string`. Use a string for exact decimal precision.

## MinExclusive

Minimum allowed value, excluding the bound itself.

**XSD:**
```xml
<xs:simpleType name="AmountType">
  <xs:restriction base="xs:decimal">
    <xs:minExclusive value="0"/>
  </xs:restriction>
</xs:simpleType>
```

**PHP:**
```php
#[Xsd\SimpleType(name: 'AmountType')]
#[Xsd\Restriction(base: 'xsd:decimal')]
#[Xsd\MinExclusive('0')]
final class AmountType implements ValueableInterface
{
    use ValueableTrait;
}
```

### `#[MinExclusive]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `value` | `@value` | Minimum allowed value, exclusive (required) |
| `id` | `@id` | Unique ID |

Targets: `TARGET_CLASS \| TARGET_PROPERTY`

Like `MaxInclusive`, the value can be passed as `int`, `float`, or `string`.

### Combining Decimal Facets

```php
#[Xsd\SimpleType(name: 'AmountType')]
#[Xsd\Restriction(base: 'xsd:decimal')]
#[Xsd\FractionDigits(2)]
#[Xsd\MaxExclusive('1000000')]
#[Xsd\MaxInclusive('999999.99')]
#[Xsd\MinExclusive('0')]
final class AmountType implements ValueableInterface
{
    use ValueableTrait;
}
```

## Notes

- For enumerated simple types, the recommended pattern is `#[SimpleType] + #[Restriction] + #[Enumeration]` (see [Migration Guide](../migration.md)).
- Both serializers enforce validation for Enumerations, Patterns, MinLength, MaxLength, FractionDigits, MaxExclusive, MaxInclusive, MinExclusive, and Whitespace at runtime.
- Length is measured in UTF-8 characters via `mb_strlen()`, not in bytes.
- Inherited length declarations are combined using the strictest constraint: the highest `minLength` and the lowest `maxLength` win.
- Inherited decimal facets are combined using the strictest constraint: the lowest `fractionDigits`, the lowest `maxExclusive`, the lowest `maxInclusive`, and the highest `minExclusive` win.
- Decimal facets and whitespace can be declared on properties. A property-level declaration overrides the class-level declaration for the same facet.
- Decimal bounds are compared as normalized decimal strings rather than floats, so no `ext-bcmath` dependency is required.
- Whitespace is normalized before validation and serialization. Without an explicit `#[Whitespace]`, no normalization is applied.
- `ValueableInterface` + `ValueableTrait` provide `getValue()`/`setValue()` for simple content.
