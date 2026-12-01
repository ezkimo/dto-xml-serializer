<?php

declare(strict_types=1);

namespace MMNewmedia\Tests\Serializer;

use DOMDocument;
use DOMElement;
use MMNewmedia\Serializer\JsonDtoSerializer;
use MMNewmedia\Serializer\XmlDtoSerializer;
use MMNewmedia\Tests\Fixtures\Namespaces;
use MMNewmedia\Tests\Fixtures\TestComplexWildcardAttributeType;
use MMNewmedia\Tests\Fixtures\TestTargetWildcardLeafType;
use MMNewmedia\Tests\Fixtures\TestWildcardLeafType;
use MMNewmedia\Tests\Fixtures\TestWildcardType;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SplObjectStorage;

final class WildcardSerializerTest extends TestCase
{
    private XmlDtoSerializer $xmlSerializer;
    private JsonDtoSerializer $jsonSerializer;

    #[\Override]
    protected function setUp(): void
    {
        $this->xmlSerializer = new XmlDtoSerializer();
        $this->xmlSerializer->setNamespaces(Namespaces::class);

        $this->jsonSerializer = new JsonDtoSerializer();
        $this->jsonSerializer->setRootClasses(['TestWildcard' => TestWildcardType::class]);
    }

    public function testXmlSerializeEmitsWildcardNodesAndAttributes(): void
    {
        $xml = $this->xmlSerializer->serialize(self::dto(
            extensions: [
                self::node(Namespaces::CAC->value, 'cac:Custom', 'one'),
                self::node(Namespaces::CBC->value, 'cbc:Extra', 'two'),
            ],
            targetExtension: self::node(Namespaces::INV->value, 'inv:TargetExtra', 'target'),
            localExtensions: self::storage(self::localNode('LocalExtra', 'local')),
            leaf: self::leaf('EXPLICIT', [
                '{urn:example:extension}revision' => '3',
                'revision' => '7',
                'code' => 'OVERRIDDEN',
            ]),
            targetLeaf: self::targetLeaf([
                '{urn:example:invoice}revision' => '4',
            ]),
        ));

        self::assertStringContainsString('xmlns:cac="urn:example:commonaggregate"', $xml);
        self::assertStringContainsString('xmlns:ext="urn:example:extension"', $xml);
        self::assertStringContainsString('<cac:Custom>one</cac:Custom>', $xml);
        self::assertStringContainsString('<cbc:Extra>two</cbc:Extra>', $xml);
        self::assertStringContainsString('<inv:TargetExtra>target</inv:TargetExtra>', $xml);
        self::assertStringContainsString('<LocalExtra>local</LocalExtra>', $xml);
        self::assertStringContainsString('<inv:Leaf code="EXPLICIT" ext:revision="3" revision="7">value</inv:Leaf>', $xml);
        self::assertStringContainsString('<inv:TargetLeaf inv:revision="4">target leaf</inv:TargetLeaf>', $xml);
        self::assertStringNotContainsString('code="OVERRIDDEN"', $xml);

        $positions = array_map(
            static fn(string $needle): int|false => strpos($xml, $needle),
            [
                '<inv:ID',
                '<cac:Custom',
                '<inv:TargetExtra',
                '<LocalExtra',
                '<inv:Leaf',
                '<inv:TargetLeaf',
            ],
        );
        $sorted = $positions;
        sort($sorted);
        self::assertSame($sorted, $positions);
    }

    public function testXmlSerializeRejectsMissingRequiredWildcardNode(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Wildcard element property "extensions" requires at least 1 node(s), got 0.');

        $this->xmlSerializer->serialize(self::dto());
    }

    public function testXmlSerializeRejectsTooManyWildcardNodes(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Wildcard element property "extensions" allows at most 2 node(s), got 3.');

        $this->xmlSerializer->serialize(self::dto(extensions: [
            self::node(Namespaces::CBC->value, 'cbc:One'),
            self::node(Namespaces::CBC->value, 'cbc:Two'),
            self::node(Namespaces::CBC->value, 'cbc:Three'),
        ]));
    }

    public function testXmlSerializeRejectsDisallowedWildcardElementNamespace(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Namespace "urn:example:extension" is not allowed by wildcard element property "extensions" '
            . '(constraint: urn:example:commonbasic, urn:example:commonaggregate).'
        );

        $this->xmlSerializer->serialize(self::dto(extensions: [
            self::node(Namespaces::EXT->value, 'ext:Custom'),
        ]));
    }

    public function testXmlSerializeRejectsQualifiedNodeForLocalWildcard(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Namespace "urn:example:commonbasic" is not allowed by wildcard element property "localExtensions" '
            . '(constraint: ##local).'
        );

        $this->xmlSerializer->serialize(self::dto(
            extensions: [self::node(Namespaces::CBC->value, 'cbc:One')],
            localExtensions: self::storage(self::node(Namespaces::CBC->value, 'cbc:Local')),
        ));
    }

    public function testXmlSerializeRejectsTargetNamespaceMismatch(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Namespace "urn:example:commonbasic" is not allowed by wildcard element property "targetExtension" '
            . '(constraint: ##targetNamespace).'
        );

        $this->xmlSerializer->serialize(self::dto(
            extensions: [self::node(Namespaces::CBC->value, 'cbc:One')],
            targetExtension: self::node(Namespaces::CBC->value, 'cbc:Target'),
        ));
    }

    public function testXmlSerializeRejectsNonDomWildcardValue(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Wildcard element property "extensions" must contain DOMNode values, got string.'
        );

        $this->xmlSerializer->serialize(self::dto(extensions: ['not-a-node']));
    }

    public function testXmlSerializeRejectsDisallowedWildcardAttributeNamespace(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Namespace "urn:example:commonbasic" is not allowed by wildcard attribute '
            . '"{urn:example:commonbasic}revision" (constraint: ##targetNamespace).'
        );

        $this->xmlSerializer->serialize(self::dto(
            extensions: [self::node(Namespaces::CBC->value, 'cbc:One')],
            targetLeaf: self::targetLeaf([
                '{urn:example:commonbasic}revision' => '1',
            ]),
        ));
    }

    public function testXmlSerializeEmitsWildcardAttributesOnComplexRoot(): void
    {
        $xml = $this->xmlSerializer->serialize(new TestComplexWildcardAttributeType(
            '1.0',
            [
                'version' => '2.0',
                '{urn:example:extension}revision' => '3',
            ],
        ));

        self::assertStringContainsString('xmlns:ext="urn:example:extension"', $xml);
        self::assertStringContainsString('version="1.0"', $xml);
        self::assertStringContainsString('ext:revision="3"', $xml);
        self::assertStringNotContainsString('version="2.0"', $xml);
        self::assertStringContainsString('<inv:ID>ID-1</inv:ID>', $xml);
    }

    public function testJsonSerializeSkipsWildcardAttributesOnComplexRoot(): void
    {
        $this->jsonSerializer->setRootClasses([
            'TestComplexWildcard' => TestComplexWildcardAttributeType::class,
        ]);

        $data = json_decode(
            $this->jsonSerializer->serialize(new TestComplexWildcardAttributeType(
                '1.0',
                ['{urn:example:extension}revision' => '3'],
            )),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            ['TestComplexWildcard' => ['ID' => 'ID-1']],
            $data,
        );
    }

    public function testJsonSerializeSkipsWildcardProperties(): void
    {
        $data = json_decode(
            $this->jsonSerializer->serialize(self::dto(
                extensions: [self::node(Namespaces::CBC->value, 'cbc:One')],
                localExtensions: self::storage(self::localNode('LocalExtra')),
                leaf: self::leaf('EXPLICIT', [
                    '{urn:example:extension}revision' => '3',
                ]),
                targetLeaf: self::targetLeaf([
                    '{urn:example:invoice}revision' => '4',
                ]),
            )),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame(
            [
                'TestWildcard' => [
                    'ID' => 'RE-42',
                    'Leaf' => [
                        'code' => 'EXPLICIT',
                        'value' => 'value',
                    ],
                    'TargetLeaf' => 'target leaf',
                ],
            ],
            $data,
        );
    }

    /**
     * @param array<array-key, mixed> $extensions
     */
    private static function dto(
        array $extensions = [],
        ?DOMElement $targetExtension = null,
        ?SplObjectStorage $localExtensions = null,
        ?TestWildcardLeafType $leaf = null,
        ?TestTargetWildcardLeafType $targetLeaf = null,
    ): TestWildcardType {
        /** @var list<DOMElement> $extensions */
        return new TestWildcardType(
            'RE-42',
            $extensions,
            $targetExtension,
            $localExtensions ?? new SplObjectStorage(),
            $leaf,
            $targetLeaf,
        );
    }

    private static function leaf(string $code, array $attributes): TestWildcardLeafType
    {
        $leaf = new TestWildcardLeafType($code, $attributes);
        $leaf->setValue('value');

        return $leaf;
    }

    /**
     * @param array<string, scalar> $attributes
     */
    private static function targetLeaf(array $attributes): TestTargetWildcardLeafType
    {
        $leaf = new TestTargetWildcardLeafType($attributes);
        $leaf->setValue('target leaf');

        return $leaf;
    }

    private static function node(string $namespace, string $qualifiedName, string $text = ''): DOMElement
    {
        $document = new DOMDocument();
        $element = $document->createElementNS($namespace, $qualifiedName);

        if ($text !== '') {
            $element->appendChild($document->createTextNode($text));
        }

        return $element;
    }

    private static function localNode(string $name, string $text = ''): DOMElement
    {
        $document = new DOMDocument();
        $element = $document->createElement($name);

        if ($text !== '') {
            $element->appendChild($document->createTextNode($text));
        }

        return $element;
    }

    private static function storage(DOMElement ...$nodes): SplObjectStorage
    {
        /** @var SplObjectStorage<DOMElement, mixed> $storage */
        $storage = new SplObjectStorage();
        foreach ($nodes as $node) {
            $storage->offsetSet($node);
        }

        return $storage;
    }
}
