<?php declare(strict_types=1);

namespace Spawnia\Sailor\Input\Types;

/**
 * @property array<\Spawnia\Sailor\Input\Types\SomeOneOf\ByList|\Spawnia\Sailor\Input\Types\SomeOneOf\ByScalar> $list
 */
class NestedOneOf extends \Spawnia\Sailor\ObjectLike
{
    /**
     * @param array<\Spawnia\Sailor\Input\Types\SomeOneOf\ByList|\Spawnia\Sailor\Input\Types\SomeOneOf\ByScalar> $list
     */
    public static function make($list): self
    {
        $instance = new self;

        if ($list !== self::UNDEFINED) {
            $instance->__set('list', $list);
        }

        return $instance;
    }

    protected function converters(): array
    {
        /** @var array<string, \Spawnia\Sailor\Convert\TypeConverter>|null $converters */
        static $converters;

        return $converters ??= [
            'list' => new \Spawnia\Sailor\Convert\NonNullConverter(new \Spawnia\Sailor\Convert\ListConverter(new \Spawnia\Sailor\Convert\NonNullConverter(new \Spawnia\Sailor\Input\Types\SomeOneOf\Converter))),
        ];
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
