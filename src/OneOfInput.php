<?php declare(strict_types=1);

namespace Spawnia\Sailor;

/** Base for generated variants of a GraphQL OneOf input object. */
abstract class OneOfInput extends ObjectLike
{
    protected function __construct() {}

    abstract public static function typeName(): string;

    public function __set(string $name, $value): void
    {
        if ($value === null) {
            $typeName = static::typeName();
            throw new \InvalidArgumentException("OneOf input object \"{$typeName}\" field \"{$name}\" must be non-null.");
        }

        parent::__set($name, $value);
    }
}
