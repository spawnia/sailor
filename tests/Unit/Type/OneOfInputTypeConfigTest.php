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
        $typeConfig = $this->lookupTypeConfig('a: ID, A: ID');

        self::assertSame('\Foo\Types\Lookup\ByA|\Foo\Types\Lookup\ByA_', $typeConfig->inputTypeReference());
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
        $typeConfig = $this->lookupTypeConfig($fields);

        $this->expectExceptionObject(new \InvalidArgumentException(
            'OneOf input field Lookup.id must be nullable and have no default value.'
        ));
        iterator_to_array($typeConfig->generateClasses());
    }

    protected function lookupTypeConfig(string $fields): OneOfInputTypeConfig
    {
        $schema = Generator::buildSchema(/* @lang GraphQL */ <<<GRAPHQL
            type Query {
                lookup(lookup: Lookup): Int
            }

            input Lookup @oneOf {
                {$fields}
            }
            GRAPHQL);
        $lookup = $schema->getType('Lookup');
        assert($lookup instanceof InputObjectType);

        $endpointConfig = \Mockery::mock(EndpointConfig::class)->makePartial();
        $endpointConfig->allows('namespace')->andReturn('Foo');

        return new OneOfInputTypeConfig($endpointConfig, $schema, $lookup);
    }
}
