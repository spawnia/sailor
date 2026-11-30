<?php declare(strict_types=1);

namespace Spawnia\Sailor\Tests\Integration;

use Spawnia\Sailor\Client;
use Spawnia\Sailor\Configuration;
use Spawnia\Sailor\EndpointConfig;
use Spawnia\Sailor\Error\InvalidDataException;
use Spawnia\Sailor\Input\Operations\TakeList;
use Spawnia\Sailor\Input\Operations\TakeOneOfInputs;
use Spawnia\Sailor\Input\Operations\TakeSomeInput;
use Spawnia\Sailor\Input\Types\NestedOneOf;
use Spawnia\Sailor\Input\Types\SomeInput;
use Spawnia\Sailor\Input\Types\SomeOneOf\ByList;
use Spawnia\Sailor\Input\Types\SomeOneOf\ByScalar;
use Spawnia\Sailor\Input\Types\SomeOneOf\Converter as SomeOneOfConverter;
use Spawnia\Sailor\Response;
use Spawnia\Sailor\Testing\MockClient;
use Spawnia\Sailor\Tests\TestCase;

final class InputTest extends TestCase
{
    public function testSomeInput(): void
    {
        $nestedInput = new SomeInput();
        $nestedInput->required = 'bar';

        $someInput = new SomeInput();
        $someInput->required = 'foo';
        $someInput->matrix = [[1, null]];
        $someInput->nested = $nestedInput;

        $answer = 42;

        TakeSomeInput::mock()
            ->expects('execute')
            ->once()
            // @phpstan-ignore-next-line loose comparison
            ->withArgs(fn (SomeInput $input): bool => $input == $someInput)
            ->andReturn(TakeSomeInput\TakeSomeInputResult::fromData(
                TakeSomeInput\TakeSomeInput::make(
                    /* takeSomeInput: */
                    $answer,
                )
            ));

        $result = TakeSomeInput::execute($someInput)
            ->errorFree();
        self::assertSame($answer, $result->data->takeSomeInput);
    }

    public function testList(): void
    {
        $values = ['unimportant' => 1, 'foo' => 2, 0 => 3, 5 => 4];

        $response = Response::fromStdClass((object) [
            'data' => null,
        ]);

        $client = \Mockery::mock(Client::class);
        $client->expects('request')
            ->once()
            ->withArgs(fn (string $query, \stdClass $variables): bool => $query === TakeList::document()
                && $variables->values === [1, 2, 3, 4])
            ->andReturn($response);

        $endpoint = \Mockery::mock(EndpointConfig::class);
        $endpoint->expects('makeClient')
            ->once()
            ->withNoArgs()
            ->andReturn($client);
        $endpoint->expects('handleEvent')
            ->twice();

        Configuration::setEndpointFor(TakeList::class, $endpoint);

        $result = TakeList::execute($values);
        self::assertNull($result->data);
    }

    public function testOneOfVariables(): void
    {
        $client = new MockClient(static fn (): Response => Response::fromStdClass((object) [
            'data' => null,
        ]));

        $endpoint = \Mockery::mock(EndpointConfig::class);
        $endpoint->allows('makeClient')->andReturn($client);
        $endpoint->allows('handleEvent');
        Configuration::setEndpointFor(TakeOneOfInputs::class, $endpoint);

        TakeOneOfInputs::execute(
            NestedOneOf::make([
                ByList::make([2, 3]),
                ByScalar::make(4),
            ]),
            ByScalar::make(1),
        );

        self::assertCount(1, $client->storedRequests);
        self::assertJsonStringEqualsJsonString(
            '{"nested":{"list":[{"list":["2","3"]},{"scalar":"4"}]},"oneOf":{"scalar":"1"}}',
            \Safe\json_encode($client->storedRequests[0]->variables),
        );
    }

    public function testOneOfInputFromStdClass(): void
    {
        $input = NestedOneOf::fromStdClass((object) [
            'list' => [
                (object) ['list' => ['2', '3']],
                (object) ['scalar' => '4'],
            ],
        ]);

        [$byList, $byScalar] = $input->list;
        self::assertInstanceOf(ByList::class, $byList);
        self::assertSame(['2', '3'], $byList->list);
        self::assertInstanceOf(ByScalar::class, $byScalar);
        self::assertSame('4', $byScalar->scalar);
    }

    public function testRejectsOneOfInputWithNoField(): void
    {
        $this->assertRejectsOneOfInput(
            new \stdClass(),
            'OneOf input object "SomeOneOf" must specify exactly one field.',
        );
    }

    public function testRejectsOneOfInputWithBothFields(): void
    {
        $this->assertRejectsOneOfInput(
            (object) [
                'scalar' => '1',
                'list' => ['2'],
            ],
            'OneOf input object "SomeOneOf" must specify exactly one field, but 2 fields were provided.',
        );
    }

    public function testRejectsOneOfInputWithUnknownField(): void
    {
        $this->assertRejectsOneOfInput(
            (object) ['unknown' => '1'],
            'OneOf input object "SomeOneOf" must specify exactly one field.',
        );
    }

    public function testRejectsNullOneOfInputField(): void
    {
        $byScalar = ByScalar::make(1);

        $this->expectExceptionObject(new \InvalidArgumentException(
            'OneOf input object "SomeOneOf" field "scalar" must be non-null.'
        ));
        $byScalar->__set('scalar', null);
    }

    public function testRejectsOneOfInputThatIsNoObject(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Expected a OneOf input object.'));
        (new SomeOneOfConverter())->fromGraphQL('1');
    }

    public function testRejectsSerializingNonVariant(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Expected a variant of the OneOf input object.'));
        (new SomeOneOfConverter())->toGraphQL(NestedOneOf::make([]));
    }

    protected function assertRejectsOneOfInput(\stdClass $oneOf, string $message): void
    {
        $this->expectExceptionObject(new InvalidDataException(
            "input: Invalid value for field list. {$message}"
        ));

        NestedOneOf::fromStdClass((object) ['list' => [$oneOf]]);
    }

    public function testMake(): void
    {
        // TODO use named arguments in PHP 8
        $input = SomeInput::make(
            /* required: */
            'foo',
            /* matrix: */
            [[]],
            /* optional: */
            null,
            /* properties: */
            [],
            /* nested: */
            SomeInput::make(
                /* required: */
                'bar',
                /* matrix: */
                [[1, null]],
                /* optional: */
                'baz'
            ),
        );

        self::assertEquals(
            (object) [
                'required' => 'foo',
                'matrix' => [[]],
                'optional' => null,
                'properties' => [],
                'nested' => (object) [
                    'required' => 'bar',
                    'matrix' => [[1, null]],
                    'optional' => 'baz',
                ],
            ],
            (new SomeInput())->toGraphQL($input)
        );
    }

    public function testOptional(): void
    {
        // TODO use named arguments in PHP 8
        $input = SomeInput::make(
            /* required: */
            'foo',
            /* matrix: */
            [[]],
            // Omitting the optional properties `optional` and `nested`
        );

        self::assertEquals(
            (object) [
                'required' => 'foo',
                'matrix' => [[]],
            ],
            (new SomeInput())->toGraphQL($input)
        );
        self::assertNull($input->optional);
        self::assertNull($input->nested);
    }

    public function testAccessUnknownProperty(): void
    {
        // TODO use named arguments in PHP 8
        $input = SomeInput::make(
            /* required: */
            'foo',
            /* matrix: */
            [[]],
        );

        $this->expectExceptionObject(new InvalidDataException('input: Unknown property nonExistent, available properties: required, matrix, optional, properties, nested.'));
        $input->nonExistent; // @phpstan-ignore-line intentionally wrong
    }
}
