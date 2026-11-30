<?php declare(strict_types=1);

namespace Spawnia\Sailor\Input\Operations\TakeOneOfInputs;

class TakeOneOfInputsErrorFreeResult extends \Spawnia\Sailor\ErrorFreeResult
{
    public TakeOneOfInputs $data;

    public static function endpoint(): string
    {
        return 'input';
    }

    public static function config(): string
    {
        return \Safe\realpath(__DIR__ . '/../../../sailor.php');
    }
}
