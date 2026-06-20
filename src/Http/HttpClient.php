<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Http;

use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Sonnenglas\Takealot\Exceptions\ApiException;
use Sonnenglas\Takealot\Exceptions\AuthenticationException;
use Sonnenglas\Takealot\Exceptions\NotFoundException;
use Sonnenglas\Takealot\Exceptions\RateLimitException;
use Sonnenglas\Takealot\Exceptions\TransportException;
use Sonnenglas\Takealot\Exceptions\ValidationException;

/**
 * Thin PSR-18 transport for the Takealot Marketplace API.
 *
 * Responsibilities: API-key authentication, JSON decoding, HTTP error → typed
 * exception mapping, and automatic retry on HTTP 429 honouring `Retry-After`.
 */
final class HttpClient
{
    /**
     * Maximum response body we will buffer into memory (8 MiB). Collection
     * endpoints can return large pages, but anything beyond this is treated as
     * a misbehaving upstream rather than parsed.
     */
    public const MAX_RESPONSE_BYTES = 8_388_608;

    /** Defensive limit for nested JSON depth. */
    private const MAX_JSON_DEPTH = 64;

    /** Hard cap (seconds) on any single retry wait, even if Retry-After is larger. */
    private const MAX_RETRY_WAIT_SECONDS = 60;

    private readonly string $baseUri;

    private readonly Sleeper $sleeper;

    public function __construct(
        private readonly string $apiKey,
        string $baseUri,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly string $userAgent = 'sonnenglas-takealot-php-sdk',
        private readonly int $maxRetries = 3,
        ?Sleeper $sleeper = null,
    ) {
        $this->baseUri = rtrim($baseUri, '/');
        $this->sleeper = $sleeper ?? new UsleepSleeper();
    }

    /**
     * Perform a GET request and return the decoded JSON body.
     *
     * @param array<string, scalar|array<int, scalar>|null> $query
     * @param array<string, string> $extraHeaders
     *
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = [], array $extraHeaders = []): array
    {
        $queryString = QueryBuilder::build($query);
        $fullPath = $queryString === '' ? $path : $path.'?'.$queryString;

        return $this->request('GET', $fullPath, $extraHeaders);
    }

    /**
     * @param array<string, string> $extraHeaders
     *
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $extraHeaders = []): array
    {
        $attempt = 0;

        while (true) {
            $request = $this->buildRequest($method, $path, $extraHeaders);

            try {
                $response = $this->httpClient->sendRequest($request);
            } catch (ClientExceptionInterface $e) {
                // Do NOT include $e->getMessage(): some PSR-18 implementations
                // embed the full outgoing request (with the X-API-Key header)
                // in their message. Keep the original as previous() instead.
                throw new TransportException(
                    sprintf('HTTP transport error (%s)', $e::class),
                    0,
                    [],
                    $e,
                );
            }

            $statusCode = $response->getStatusCode();

            if ($statusCode === 429 && $attempt < $this->maxRetries) {
                $retryAfter = self::parseRetryAfter($response->getHeaderLine('Retry-After'));
                $this->sleeper->sleep($this->retryDelayMs($retryAfter, $attempt));
                $attempt++;

                continue;
            }

            return $this->decodeResponse($response);
        }
    }

    /**
     * @param array<string, string> $extraHeaders
     */
    private function buildRequest(string $method, string $path, array $extraHeaders): RequestInterface
    {
        $uri = $this->baseUri.'/'.ltrim($path, '/');

        $request = $this->requestFactory->createRequest($method, $uri)
            ->withHeader('X-API-Key', $this->apiKey)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', $this->userAgent);

        foreach ($extraHeaders as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(ResponseInterface $response): array
    {
        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();

        if (strlen($rawBody) > self::MAX_RESPONSE_BYTES) {
            throw new ApiException(
                'Response body exceeds the maximum allowed size of '.self::MAX_RESPONSE_BYTES.' bytes',
                $statusCode,
            );
        }

        $payload = $this->parseJson($rawBody, $statusCode);

        if ($statusCode >= 200 && $statusCode < 300) {
            return $payload;
        }

        $message = $this->extractMessage($payload, $statusCode);

        throw match (true) {
            $statusCode === 400 => new ValidationException($message, $statusCode, $payload),
            $statusCode === 401, $statusCode === 403 => new AuthenticationException($message, $statusCode, $payload),
            $statusCode === 404 => new NotFoundException($message, $statusCode, $payload),
            $statusCode === 429 => new RateLimitException(
                $message,
                $statusCode,
                $payload,
                null,
                self::parseRetryAfter($response->getHeaderLine('Retry-After')),
            ),
            default => new ApiException($message, $statusCode, $payload),
        };
    }

    private function retryDelayMs(?int $retryAfterSeconds, int $attempt): int
    {
        if ($retryAfterSeconds !== null) {
            return min($retryAfterSeconds, self::MAX_RETRY_WAIT_SECONDS) * 1000;
        }

        // Exponential backoff: 1s, 2s, 4s, … capped at MAX_RETRY_WAIT_SECONDS.
        $seconds = (int) min(2 ** $attempt, self::MAX_RETRY_WAIT_SECONDS);

        return $seconds * 1000;
    }

    /**
     * Parse a `Retry-After` header (RFC 7231 §7.1.3): either a non-negative
     * integer number of seconds, or an HTTP-date. Returns null when missing or
     * unparseable, 0 when the HTTP-date is already in the past.
     */
    private static function parseRetryAfter(string $headerValue): ?int
    {
        if ($headerValue === '') {
            return null;
        }

        if (ctype_digit($headerValue)) {
            return (int) $headerValue;
        }

        $timestamp = strtotime($headerValue);
        if ($timestamp === false) {
            return null;
        }

        return max(0, $timestamp - time());
    }

    /**
     * @return array<string, mixed>
     */
    private function parseJson(string $rawBody, int $statusCode): array
    {
        if (trim($rawBody) === '') {
            return [];
        }

        try {
            $decoded = json_decode($rawBody, true, self::MAX_JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new ApiException('Invalid JSON response from Takealot API', $statusCode, [], $e);
        }

        if (! is_array($decoded)) {
            throw new ApiException('Invalid JSON response from Takealot API', $statusCode);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * Takealot surfaces error messages under a few shapes:
     *   - `{ "message": "..." }`            — DefaultError
     *   - `{ "title": "..." }`              — simple Error
     *   - `{ "errors": [ { "title": ... } ] }` — ValidationError / ForbiddenError
     *
     * @param array<string, mixed> $payload
     */
    private function extractMessage(array $payload, int $statusCode): string
    {
        foreach (['message', 'title', 'detail'] as $key) {
            $value = $payload[$key] ?? null;
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        $errors = $payload['errors'] ?? null;
        if (is_array($errors) && isset($errors[0]) && is_array($errors[0])) {
            foreach (['title', 'detail', 'message'] as $key) {
                $value = $errors[0][$key] ?? null;
                if (is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        return "HTTP {$statusCode} from Takealot API";
    }
}
