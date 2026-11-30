<?php declare(strict_types=1);

namespace Spawnia\Sailor\Tests\Unit\Type;

use GraphQL\Type\Definition\InputObjectType;
use Spawnia\Sailor\Codegen\Generator;
use Spawnia\Sailor\EndpointConfig;
use Spawnia\Sailor\Tests\TestCase;
use Spawnia\Sailor\Type\OneOfInputTypeConfig;

final class OneOfInputTypeConfigTest extends TestCase
{
    public function testSuffixesVariantNamesThatDifferOnlyInCase(): void
    {
        $typeConfig = $this->someOneOfTypeConfig('a: ID, A: ID');

        self::assertSame('\Foo\Types\SomeOneOf\A|\Foo\Types\SomeOneOf\A_', $typeConfig->inputTypeReference());
    }

    public function testSuffixesVariantNameThatCollidesWithConverter(): void
    {
        $typeConfig = $this->someOneOfTypeConfig('converter: ID');

        self::assertSame('\Foo\Types\SomeOneOf\Converter_', $typeConfig->inputTypeReference());
    }

    /** @return iterable<array{string}> */
    public static function invalidFields(): iterable
    {
        yield 'non-null' => ['id: ID!'];
        yield 'default value' => ['id: ID = 1'];
    }

    /** @dataProvider invalidFields */
    public function testRejectsInvalidFields(string $fields): void
    {
        $typeConfig = $this->someOneOfTypeConfig($fields);

        $this->expectExceptionObject(new \InvalidArgumentException(
            'OneOf input field SomeOneOf.id must be nullable and have no default value.'
        ));
        iterator_to_array($typeConfig->generateClasses());
    }

    protected function someOneOfTypeConfig(string $fields): OneOfInputTypeConfig
    {
        $schema = Generator::buildSchema(/* @lang GraphQL */ <<<GRAPHQL
            type Query {
                takeOneOf(oneOf: SomeOneOf): Int
            }

            input SomeOneOf @oneOf {
                {$fields}
            }
            GRAPHQL);
        $someOneOf = $schema->getType('SomeOneOf');
        assert($someOneOf instanceof InputObjectType);

        $endpointConfig = \Mockery::mock(EndpointConfig::class)->makePartial();
        $endpointConfig->allows('namespace')->andReturn('Foo');

        return new OneOfInputTypeConfig($endpointConfig, $schema, $someOneOf);
    }
}
