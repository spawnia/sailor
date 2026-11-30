<?php declare(strict_types=1);

namespace Spawnia\Sailor\Input\Operations\TakeOneOfInputs;

class TakeOneOfInputsResult extends \Spawnia\Sailor\Result
{
    public ?TakeOneOfInputs $data = null;

    protected function setData(\stdClass $data): void
    {
        $this->data = TakeOneOfInputs::fromStdClass($data);
    }

    /**
     * Useful for instantiation of successful mocked results.
     *
     * @return static
     */
    public static function fromData(TakeOneOfInputs $data): self
    {
        $instance = new static;
        $instance->data = $data;

        return $instance;
    }

    public function errorFree(): TakeOneOfInputsErrorFreeResult
    {
        return TakeOneOfInputsErrorFreeResult::fromResult($this);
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
