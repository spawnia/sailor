<?php declare(strict_types=1);

namespace Spawnia\Sailor\Input\Operations;

/**
 * @extends \Spawnia\Sailor\Operation<\Spawnia\Sailor\Input\Operations\TakeOneOfInputs\TakeOneOfInputsResult>
 */
class TakeOneOfInputs extends \Spawnia\Sailor\Operation
{
    /**
     * @param \Spawnia\Sailor\Input\Types\NestedOneOf $nested
     * @param \Spawnia\Sailor\Input\Types\SomeOneOf\ByList|\Spawnia\Sailor\Input\Types\SomeOneOf\ByScalar|null $oneOf
     */
    public static function execute(
        $nested,
        $oneOf = 'Special default value that allows Sailor to differentiate between explicitly passing null and not passing a value at all.',
    ): TakeOneOfInputs\TakeOneOfInputsResult {
        return self::executeOperation(
            $nested,
            $oneOf,
        );
    }

    protected static function converters(): array
    {
        /** @var array<int, array{string, \Spawnia\Sailor\Convert\TypeConverter}>|null $converters */
        static $converters;

        return $converters ??= [
            ['nested', new \Spawnia\Sailor\Convert\NonNullConverter(new \Spawnia\Sailor\Input\Types\NestedOneOf)],
            ['oneOf', new \Spawnia\Sailor\Convert\NullConverter(new \Spawnia\Sailor\Input\Types\SomeOneOf\Converter)],
        ];
    }

    public static function document(): string
    {
        return /* @lang GraphQL */ 'query TakeOneOfInputs($nested: NestedOneOf!, $oneOf: SomeOneOf) {
          __typename
          takeOneOfInputs(nested: $nested, oneOf: $oneOf)
        }';
    }

    public static function endpoint(): string
    {
        return 'input';
    }

    public static function config(): string
    {
        return \Safe\realpath(__DIR__ . '/../../sailor.php');
    }
}
