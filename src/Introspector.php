<?php declare(strict_types=1);

namespace Spawnia\Sailor;

use GraphQL\Type\Introspection;
use GraphQL\Utils\BuildClientSchema;
use GraphQL\Utils\SchemaPrinter;
use Spawnia\Sailor\Error\Error;
use Spawnia\Sailor\Error\ResultErrorsException;
use stdClass;

/** @internal */
class Introspector
{
    protected EndpointConfig $endpointConfig;

    protected string $endpointName;

    protected string $configFile;

    public function __construct(EndpointConfig $endpointConfig, string $configFile, string $endpointName)
    {
        $this->endpointConfig = $endpointConfig;
        $this->configFile = $configFile;
        $this->endpointName = $endpointName;
    }

    public function introspect(): void
    {
        $client = $this->endpointConfig->makeClient();
        $introspectionResult = $this->fetchWithFallback($client);

        $schema = BuildClientSchema::build(
            // @phpstan-ignore argument.type (we know a stdClass converts to an associative array)
            Json::stdClassToAssoc($introspectionResult->data)
        );

        $schemaString = SchemaPrinter::doPrint($schema);

        \Safe\file_put_contents(
            $this->endpointConfig->schemaPath(),
            $schemaString
        );
    }

    protected function fetchWithFallback(Client $client): Response
    {
        $options = [
            'directiveIsRepeatable' => true,
            'specifiedByURL' => true,
        ];
        $oneOfOptions = $options + ['typeIsOneOf' => true];

        // Older graphql-php versions ignore the typeIsOneOf option.
        if (Introspection::getIntrospectionQuery($oneOfOptions) !== Introspection::getIntrospectionQuery($options)) {
            try {
                return $this->fetchIntrospectionResult($client, $oneOfOptions);
            } catch (\Throwable $_) {
                // Retry without isOneOf while still requesting the other optional fields.
            }
        }

        try {
            return $this->fetchIntrospectionResult($client, $options);
        } catch (\Throwable $_) {
            return $this->fetchIntrospectionResult($client, [
                'directiveIsRepeatable' => false,
                'specifiedByURL' => false,
            ]);
        }
    }

    // TODO use @phpstan-import-type IntrospectionOptions from Introspection after requiring webonyx/graphql-php ^15.33
    /** @param array{directiveIsRepeatable: bool, specifiedByURL: bool, typeIsOneOf?: bool} $introspectionQueryOptions */
    protected function fetchIntrospectionResult(Client $client, array $introspectionQueryOptions): Response
    {
        $response = $client->request(
            Introspection::getIntrospectionQuery($introspectionQueryOptions)
        );

        if (isset($response->errors)) {
            $parsedErrors = array_map(function (\stdClass $raw): Error {
                $parsed = $this->endpointConfig->parseError($raw);
                $parsed->configFile = $this->configFile;
                $parsed->endpointName = $this->endpointName;

                return $parsed;
            }, $response->errors);

            throw new ResultErrorsException($parsedErrors, $this->configFile, $this->endpointName);
        }

        return $response;
    }
}
