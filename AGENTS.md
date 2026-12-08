# AGENTS.md

## Project Overview

MMNewmedia/dto-xml-serializer is a PHP 8.4+ library for DTO <-> XML and DTO <-> JSON serialization driven by XSD-like PHP attribute classes. It is the serialization core originally extracted from the ezkimo/x-rechnung project (xRechnung / EN 16931), where the generated models for both CII (Cross-Industry Invoice) and UBL 2.1 use these attributes. The library uses Laminas Serializer adapters.

## Tech Stack

- PHP ^8.4|^8.5
- ext-dom, ext-json, ext-mbstring
- laminas/laminas-serializer ^4.0
- PHPUnit ^13.0, Psalm ^6.5

## Project Structure

- `src/Xsd/` - PHP attribute classes that mirror XSD constructs (Element, ComplexType, SimpleContent, Extension, SimpleType, Restriction, Pattern, MinLength, MaxLength, FractionDigits, MaxInclusive, MinExclusive, Enumeration, Attribute, Sequence, Schema, RootElement, etc.)
- `src/Serializer/` - JsonDtoSerializer, XmlDtoSerializer (Laminas Serializer adapters), and validation traits (EnumerationValidator, PatternValidator, StringLengthValidator, DecimalValidator)
- `src/Data/` - SequenceHeap for XSD sequence ordering
- `src/Model/` - ValueableInterface / ValueableTrait for simple content types

## Conventions

- Attributes are `final readonly` classes with `declare(strict_types=1)`, namespace `MMNewmedia\Xsd`
- Constructor properties are public (mirroring XSD element attributes)
- Attributes use `#[Attribute(...)]` with appropriate targets (`TARGET_CLASS`, `TARGET_PROPERTY`, or combined)
- Repeatable attributes use `Attribute::IS_REPEATABLE` (e.g. `Pattern`)
- Serializers use reflection to read attributes and validate values
- Enumerations are validated via `EnumerationValidator` trait walking inheritance tree
- Patterns are validated via `PatternValidator` trait walking inheritance tree (separate from enumeration validation)
- String lengths are validated via `StringLengthValidator` trait walking inheritance tree; inherited bounds are intersected (strictest wins)
- Decimal facets are validated via `DecimalValidator` trait walking inheritance tree; inherited facets are intersected (lowest `fractionDigits`, lowest `maxInclusive`, highest `minExclusive` win)
- Decimal comparison uses normalized decimal strings, not floats; no `ext-bcmath` dependency
- Simple content types implement `ValueableInterface` via `ValueableTrait`
- Namespace handling: set namespace enum via `setNamespaces()`, use property-level namespaces with `setUsePropertyNamespaces(true)`
- Sequence ordering is managed via `#[Sequence(position: ...)]` and `SequenceHeap`

## Testing

- Tests: `composer test` or `vendor/bin/phpunit`
- Static analysis: `composer psalm` (Psalm level 5)
- Test fixtures in `tests/Fixtures/`
- Unit tests in `tests/Xsd/`, serializer tests in `tests/Serializer/`

## Releases

The version is derived from the git tag - `composer.json` deliberately has no `version` field, so Packagist resolves it from the tag.

- Tags use plain semantic versions without a `v` prefix (`1.0.10`), matching the existing history
- Annotated tags point at the merge commit on `main`
- Releasing from a clean `main`:

```bash
git checkout main && git pull --ff-only
git tag -a 1.0.11 -m "Release 1.0.11"
git push origin 1.0.11
```

Pushing the tag triggers two things:

- `.github/workflows/release.yml` creates the GitHub Release with auto-generated notes from the merged pull requests
- Packagist publishes the version via the webhook it maintains on this repository (the package page shows "This package is auto-updated")

A release that was missed can be created manually via **Actions -> Release -> Run workflow**, passing the existing tag. The workflow fails if the release already exists, so it never overwrites a published release.

The release workflow checks out the repository and passes `--repo "${{ github.repository }}"` to `gh release create`. Both are required: without the checkout the runner has no git context, and `gh` fails with `failed to run git: fatal: not a git repository`. The `--repo` flag makes the target repository explicit and removes the dependency on the local clone entirely.

## Development Guidelines

- Follow existing attribute patterns when adding new XSD constructs
- Keep validation logic separate by concern (enumeration vs pattern) - use separate validator traits
- Maintain backward compatibility; deprecate via `@deprecated` docblocks when replacing patterns
- All classes must be strictly typed with `declare(strict_types=1)`
- Use PSR-4 autoloading as configured in composer.json

## Recent Changes

- Added `#[SimpleType]`, `#[Restriction]`, `#[Pattern]` attributes (issue #5)
- Added `PatternValidator` trait for pattern validation (separated from `EnumerationValidator`)
- Deprecated `#[SimpleContent] + #[Extension] + #[Enumeration]` in favor of `#[SimpleType] + #[Restriction] + #[Enumeration]` for enumerated simple types
- Marked `Extension` as deprecated with `@deprecated` docblock
- Pattern validation enforced by both serializers, throwing `RuntimeException` on mismatch
- Added a CI workflow running tests and static analysis on pull requests (issue #11)
- Added a release workflow creating GitHub Releases from version tags (issue #13)
- Added `#[MinLength]` and `#[MaxLength]` attributes for `xsd:string` simple type restrictions (issue #17)
- Added `StringLengthValidator` trait; length is measured in UTF-8 characters via `mb_strlen`, inherited bounds use the strictest constraint
- Length validation enforced by both serializers, throwing `RuntimeException` on violation
- Added `#[FractionDigits]`, `#[MaxInclusive]`, and `#[MinExclusive]` attributes for `xsd:decimal` simple type restrictions (issue #19)
- Added `DecimalValidator` trait; values are compared as exact normalized decimal strings, inherited facets use the strictest constraint, and non-decimal values throw a `RuntimeException`
- Decimal validation enforced by both serializers during serialization and by `JsonDtoSerializer` during deserialization
- Added `#[MaxExclusive]` for `xsd:decimal`; property-level decimal facets now override class-level facets (issue #38)
- Added `#[Whitespace]` and `WhitespaceType`; whitespace is normalized before all validators, with `collapse` > `replace` > `preserve` for inherited declarations (issue #39)
- Added `#[Any]`, `#[AnyAttribute]`, `WildcardNamespaceType`, and `ProcessContentsType`; the XML serializer emits DOM wildcard nodes and Clark-notation wildcard attributes with namespace validation, while JSON skips wildcards (issues #35, #36)
- Added `#[ListType]` for `xs:list` simple types with class-level and property-level declarations, per-item validation, XML lexical output, and JSON array output/deserialization (issue #33)
- Added `#[UnionType]` for `xs:union` simple types with ordered first-match validation, built-in XSD member coercion, XML lexical output, and JSON type-preserving output/deserialization (issue #34)
- Added `#[All]` for `xs:all` groups with declaration-order XML output, any-order JSON input, and `AllValidator` occurrence checks (issue #31)
- Added `#[XsiType]` for `xsi:type` emission on nested and root elements, with reserved `xsi` prefix and namespace-aware type QNames (issue #32)
- Added `#[MixedContent]` and `#[Text]` for mixed-content XML output; `ComplexType::$mixed` is deprecated but still honored (issue #37)
- Added `substitutionGroup` to `#[RootElement]` as metadata-only QName support; the serialized element name is unchanged (issue #41)
- Added `#[Assertion]` and `AssertionInterface` for repeatable class-level cross-field checks; `AssertionValidator` evaluates inherited assertions parent-first and both serializers validate root and nested objects (issue #40)
- Fixed `XmlDtoSerializer` formatting of raw `DateTimeImmutable` values for `xsd:date`/`xsd:dateTime` elements, attributes, and collections; `ValueableInterface` date wrappers now format according to their serialized base type (issue #47)
