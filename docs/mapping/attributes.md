# Attributes (XSD <-> PHP)

XML attributes are represented with `#[Attribute]` on properties.

## XSD

```xml
<xs:attribute name="currencyID" type="xs:string" use="optional"/>
```

## PHP

```php
use MMNewmedia\Xsd;

public function __construct(
    #[Xsd\Attribute(name: 'currencyID', type: 'xsd:string', use: Xsd\AttributeUseType::OPTIONAL)]
    public ?string $currencyID = null,
) {}
```

### `#[Attribute]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `default` | `@default` | Default value |
| `fixed` | `@fixed` | Fixed value |
| `form` | `@form` | `qualified` or `unqualified` (`AttributeFormType`) |
| `id` | `@id` | Unique ID |
| `name` | `@name` | Attribute name |
| `ref` | `@ref` | Attribute reference |
| `type` | `@type` | Attribute type |
| `use` | `@use` | `optional`, `prohibited`, or `required` (`AttributeUseType`) |

Targets: `TARGET_PROPERTY`

### Enums

- `MMNewmedia\Xsd\AttributeFormType`
- `MMNewmedia\Xsd\AttributeUseType`

## AnyAttribute (Wildcards)

`#[AnyAttribute]` maps `xs:anyAttribute` and lets a property carry extension attributes from other namespaces. The property value is an associative array keyed in Clark notation (`{namespace}localName`) or by an unqualified name.

**XSD:**
```xml
<xs:anyAttribute namespace="##any" processContents="lax"/>
```

**PHP:**
```php
use MMNewmedia\Xsd;

#[Xsd\SimpleContent]
#[Xsd\Extension(base: 'xsd:string')]
#[Xsd\Schema(targetNamespace: 'urn:example:invoice')]
final class ExtensionType implements ValueableInterface
{
    use ValueableTrait;

    public function __construct(
        #[Xsd\Attribute(name: 'code', type: 'xsd:string', use: Xsd\AttributeUseType::OPTIONAL)]
        public ?string $code = null,

        #[Xsd\AnyAttribute(
            namespace: Xsd\WildcardNamespaceType::ANY,
            processContents: Xsd\ProcessContentsType::LAX,
        )]
        public array $extraAttributes = [],
    ) {}
}
```

```php
new ExtensionType('ABC', [
    '{urn:example:invoice}revision' => '3',
    'revision' => '7',
]);
```

Qualified names are emitted with the configured namespace prefix, while unqualified keys remain unchanged:

```xml
<inv:Extension code="ABC" inv:revision="3" revision="7">value</inv:Extension>
```

### `#[AnyAttribute]` Properties

| Property | XSD | Description |
| --- | --- | --- |
| `namespace` | `@namespace` | Constraint: `##any`, `##other`, `##local`, `##targetNamespace`, URI(s), or enum(s); `null` means `##any` |
| `id` | `@id` | Unique ID |
| `processContents` | `@processContents` | `skip`, `lax`, or `strict` (default `strict`) |

Targets: `TARGET_PROPERTY`

Unlike elements, attributes are unordered, so `#[AnyAttribute]` properties do not need `#[Sequence]`.

Namespace constraints use the same rules as [`#[Any]`](complex-types.md#any-wildcards), resolved from the class's `#[Schema]`. While serializing:

- prefixes for wildcard attribute namespaces are declared on the root element;
- explicit `#[Attribute]` declarations win over wildcard attributes with the same name;
- namespace violations throw a `RuntimeException`;
- `JsonDtoSerializer` skips `#[AnyAttribute]` properties.

`MMNewmedia\Xsd\WildcardNamespaceType` and `MMNewmedia\Xsd\ProcessContentsType` provide the XSD enum values.
