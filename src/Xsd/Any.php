<?php

declare(strict_types=1);

namespace MMNewmedia\Xsd;

use Attribute;
use BackedEnum;
use RuntimeException;

/**
 * XSD xs:any wildcard declaration on a property.
 *
 * The property value must contain DOMNode instances, either a single node or a
 * collection (array or SplObjectStorage) of nodes.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Any
{
    /**
     * Normalized wildcard namespace constraints.
     *
     * @var list<string>
     */
    public array $namespace;

    public ?ProcessContentsType $processContents;

    /**
     * @param array<array-key, BackedEnum|string>|BackedEnum|string|null $namespace
     */
    public function __construct(
        public ?string $id = null,
        array|BackedEnum|string|null $namespace = null,
        ProcessContentsType|string|null $processContents = null,
        public ?int $maxOccurs = null,
        public ?int $minOccurs = null,
    ) {
        $this->namespace = self::normalizeNamespace($namespace);
        $this->processContents = self::normalizeProcessContents($processContents);
    }

    /**
     * @param array<array-key, BackedEnum|string>|BackedEnum|string|null $namespace
     * @return list<string>
     */
    private static function normalizeNamespace(array|BackedEnum|string|null $namespace): array
    {
        if ($namespace === null) {
            return [WildcardNamespaceType::ANY->value];
        }

        $values = is_array($namespace) ? $namespace : [$namespace];

        if ($values === []) {
            return [WildcardNamespaceType::ANY->value];
        }

        $normalized = [];

        foreach ($values as $value) {
            if ($value instanceof BackedEnum) {
                $value = $value->value;
            }

            if (!is_string($value) || $value === '') {
                throw new RuntimeException('Wildcard namespace constraints must be non-empty strings or backed enums.');
            }

            self::assertValidNamespaceConstraint($value);
            $normalized[] = $value;
        }

        return array_values(array_unique($normalized));
    }

    private static function assertValidNamespaceConstraint(string $constraint): void
    {
        if (!str_starts_with($constraint, '##')) {
            return;
        }

        $tokens = array_map(
            static fn(WildcardNamespaceType $type): string => $type->value,
            WildcardNamespaceType::cases(),
        );

        if (!in_array($constraint, $tokens, true)) {
            throw new RuntimeException(sprintf(
                'Invalid wildcard namespace constraint "%s". Expected one of: %s.',
                $constraint,
                implode(', ', $tokens),
            ));
        }
    }

    private static function normalizeProcessContents(
        ProcessContentsType|string|null $processContents,
    ): ?ProcessContentsType {
        if ($processContents === null || $processContents instanceof ProcessContentsType) {
            return $processContents;
        }

        $normalized = ProcessContentsType::tryFrom($processContents);
        if ($normalized === null) {
            throw new RuntimeException(sprintf(
                'Invalid processContents "%s". Expected one of: %s.',
                $processContents,
                implode(', ', array_map(
                    static fn(ProcessContentsType $type): string => $type->value,
                    ProcessContentsType::cases(),
                )),
            ));
        }

        return $normalized;
    }
}
