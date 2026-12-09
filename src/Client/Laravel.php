<?php declare(strict_types=1);

namespace Spawnia\Sailor\Client;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Spawnia\Sailor\Client;
use Spawnia\Sailor\Response;

/** @phpstan-type Configure callable(PendingRequest): PendingRequest */
class Laravel implements Client
{
    protected string $uri;

    /** @var Configure|null */
    protected $configure;

    /** @param Configure|null $configure Adds headers, timeouts or authentication to each request */
    public function __construct(string $uri, ?callable $configure = null)
    {
        $this->uri = $uri;
        $this->configure = $configure;
    }

    public function request(string $query, ?\stdClass $variables = null): Response
    {
        $json = ['query' => $query];
        if (! is_null($variables)) {
            $json['variables'] = $variables;
        }

        $request = Http::acceptJson();
        if ($this->configure !== null) {
            $request = ($this->configure)($request);
        }

        $response = $request->asJson()->post($this->uri, $json)->toPsrResponse();
        $body = $response->getBody();
        // Laravel hooks such as response middleware may have read the body already
        if ($body->isSeekable()) {
            $body->rewind();
        }

        return Response::fromResponseInterface($response);
    }
}
