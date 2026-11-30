<?php declare(strict_types=1);

namespace Spawnia\Sailor\Input\Types\SomeOneOf;

/**
 * @property array<int|string> $list
 */
final class ByList extends \Spawnia\Sailor\OneOfInput
{
    /**
     * @param array<int|string> $value
     */
    public static function make($value): self
    {
        $instance = new self;

        $instance->__set('list', $value);

        return $instance;
    }

    protected function converters(): array
    {
        /** @var array<string, \Spawnia\Sailor\Convert\TypeConverter>|null $converters */
        static $converters;

        return $converters ??= [
            'list' => new \Spawnia\Sailor\Convert\NonNullConverter(new \Spawnia\Sailor\Convert\ListConverter(new \Spawnia\Sailor\Convert\NonNullConverter(new \Spawnia\Sailor\Convert\IDConverter))),
        ];
    }

    public static function typeName(): string
    {
        return 'SomeOneOf';
    }

    public static function endpoint(): string
    {
        return 'input';
    }

    public static function config(): string
    {
        return \Safe\realpath(__DIR__ . '/../../../sailor.php');
    }
}
