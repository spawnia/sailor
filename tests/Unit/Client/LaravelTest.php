<?php declare(strict_types=1);

namespace Spawnia\Sailor\Tests\Unit\Client;

use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Response as Psr7Response;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use Spawnia\Sailor\Client\Laravel;
use Spawnia\Sailor\Error\UnexpectedResponse;
use Spawnia\Sailor\Tests\TestCase;

/** @requires function Illuminate\Http\Client\Factory::fake */
final class LaravelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::swap(new Factory());
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();

        parent::tearDown();
    }

    public function testPostsQueryAndVariablesAsJson(): void
    {
        $uri = 'https://simple.bar/graphql';
        Http::fake([$uri => Factory::response(/* @lang JSON */ '{"data": {"simple": "bar"}}')]);

        $client = new Laravel($uri);
        $response = $client->request(/* @lang GraphQL */ 'query ($a: Int) {simple}', (object) ['a' => 1]);

        self::assertEquals((object) ['simple' => 'bar'], $response->data);

        Http::assertSent(static function (Request $request) use ($uri): bool {
            return $request->method() === 'POST'
                && $request->hasHeader('Accept', 'application/json')
                && $request->url() === $uri
                && $request->body() === /* @lang JSON */ '{"query":"query ($a: Int) {simple}","variables":{"a":1}}';
        });
    }

    public function testOmitsVariablesWhenNull(): void
    {
        Http::fake(['*' => Factory::response(/* @lang JSON */ '{"data": {}}')]);

        (new Laravel('https://simple.bar/graphql'))->request('{simple}');

        Http::assertSent(static fn (Request $request): bool => $request->body() === /* @lang JSON */ '{"query":"{simple}"}');
    }

    public function testAppliesConfigureCallable(): void
    {
        Http::fake(['*' => Factory::response(/* @lang JSON */ '{"data": {}}')]);

        $client = new Laravel(
            'https://simple.bar/graphql',
            static fn (PendingRequest $request): PendingRequest => $request->withToken('secret')
        );
        $client->request('{simple}');

        Http::assertSent(static fn (Request $request): bool => $request->header('Authorization') === ['Bearer secret']);
    }

    public function testReadsBodyConsumedByMiddleware(): void
    {
        Http::fake(['*' => Factory::response(/* @lang JSON */ '{"data": {"simple": "bar"}}')]);

        $client = new Laravel(
            'https://simple.bar/graphql',
            static fn (PendingRequest $request): PendingRequest => $request->withMiddleware(Middleware::mapResponse(
                static function (ResponseInterface $response): ResponseInterface {
                    $response->getBody()->getContents();

                    return $response;
                }
            ))
        );

        self::assertEquals((object) ['simple' => 'bar'], $client->request('{simple}')->data);
    }

    public function testReadsNonSeekableBody(): void
    {
        Http::fake(['*' => Factory::response(/* @lang JSON */ '{"data": {"simple": "bar"}}')]);

        $client = new Laravel(
            'https://simple.bar/graphql',
            static fn (PendingRequest $request): PendingRequest => $request->withMiddleware(Middleware::mapResponse(
                static fn (ResponseInterface $response): ResponseInterface => new Psr7Response(
                    $response->getStatusCode(),
                    $response->getHeaders(),
                    new NoSeekStream(Utils::streamFor($response->getBody()->getContents()))
                )
            ))
        );

        self::assertEquals((object) ['simple' => 'bar'], $client->request('{simple}')->data);
    }

    public function testSendsJsonAlthoughConfiguredAsForm(): void
    {
        Http::fake(['*' => Factory::response(/* @lang JSON */ '{"data": {"simple": "bar"}}')]);

        $client = new Laravel(
            'https://simple.bar/graphql',
            static fn (PendingRequest $request): PendingRequest => $request->asForm()
        );
        $client->request('{simple}');

        Http::assertSent(static fn (Request $request): bool => $request->isJson()
            && $request->data() === ['query' => '{simple}']);
    }

    public function testThrowsOnUnexpectedStatusCode(): void
    {
        Http::fake(['*' => Factory::response('', 500)]);

        $this->expectException(UnexpectedResponse::class);
        (new Laravel('https://simple.bar/graphql'))->request('{simple}');
    }

    public function testThrowsOnUnfakedRequest(): void
    {
        Http::preventStrayRequests();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Attempted request to [https://simple.bar/graphql] without a matching fake.');
        (new Laravel('https://simple.bar/graphql'))->request('{simple}');
    }
}
