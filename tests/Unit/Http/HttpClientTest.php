<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Http;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Exceptions\AuthenticationException;
use Sonnenglas\Takealot\Exceptions\NotFoundException;
use Sonnenglas\Takealot\Exceptions\RateLimitException;
use Sonnenglas\Takealot\Exceptions\TransportException;
use Sonnenglas\Takealot\Exceptions\ValidationException;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Http\Sleeper;

final class HttpClientTest extends TestCase
{
    private MockClient $mock;

    private RecordingSleeper $sleeper;

    private HttpClient $http;

    protected function setUp(): void
    {
        $this->mock = new MockClient();
        $this->sleeper = new RecordingSleeper();
        $factory = new HttpFactory();
        $this->http = new HttpClient(
            apiKey: 'key_test_abc',
            baseUri: 'https://marketplace-api.takealot.com/v1',
            httpClient: $this->mock,
            requestFactory: $factory,
            sleeper: $this->sleeper,
        );
    }

    #[Test]
    public function it_sends_the_api_key_header_and_decodes_json(): void
    {
        $this->mock->addResponse(new Response(200, [], '{"items":[],"limit":20}'));

        $body = $this->http->get('/sales');

        $request = $this->mock->getRequests()[0];
        $this->assertSame('key_test_abc', $request->getHeaderLine('X-API-Key'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertStringEndsWith('/v1/sales', (string) $request->getUri());
        $this->assertSame(['items' => [], 'limit' => 20], $body);
    }

    #[Test]
    public function it_builds_query_strings_with_repeated_array_params(): void
    {
        $this->mock->addResponse(new Response(200, [], '{}'));

        $this->http->get('/sales', [
            'order_date__gte' => '2026-01-01',
            'limit' => 50,
            'include_count' => true,
            'fields' => ['order_id', 'sku'],
            'skip_me' => null,
        ]);

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('order_date__gte=2026-01-01', $uri);
        $this->assertStringContainsString('limit=50', $uri);
        $this->assertStringContainsString('include_count=true', $uri);
        $this->assertStringContainsString('fields=order_id', $uri);
        $this->assertStringContainsString('fields=sku', $uri);
        $this->assertStringNotContainsString('skip_me', $uri);
    }

    #[Test]
    public function it_throws_validation_exception_on_400(): void
    {
        $this->mock->addResponse(new Response(400, [], '{"errors":[{"title":"Invalid field value"}]}'));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid field value');
        $this->http->get('/sales');
    }

    #[Test]
    public function it_throws_authentication_exception_on_403(): void
    {
        $this->mock->addResponse(new Response(403, [], '{"errors":[{"title":"Forbidden"}]}'));

        $this->expectException(AuthenticationException::class);
        $this->http->get('/sales');
    }

    #[Test]
    public function it_throws_not_found_exception_on_404_with_empty_body(): void
    {
        $this->mock->addResponse(new Response(404, [], ''));

        $this->expectException(NotFoundException::class);
        $this->http->get('/returns/999');
    }

    #[Test]
    public function it_retries_on_429_then_succeeds_honouring_retry_after(): void
    {
        $this->mock->addResponse(new Response(429, ['Retry-After' => '2'], '{"message":"slow down"}'));
        $this->mock->addResponse(new Response(200, [], '{"items":[]}'));

        $body = $this->http->get('/sales');

        $this->assertSame(['items' => []], $body);
        $this->assertCount(2, $this->mock->getRequests());
        $this->assertSame([2000], $this->sleeper->sleeps, 'Should sleep 2s (2000ms) from Retry-After');
    }

    #[Test]
    public function it_throws_rate_limit_exception_after_exhausting_retries(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->mock->addResponse(new Response(429, ['Retry-After' => '1'], '{"message":"too many"}'));
        }

        try {
            $this->http->get('/sales');
            $this->fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            $this->assertSame(429, $e->statusCode);
            $this->assertSame(1, $e->retryAfter);
            // default maxRetries = 3 → 1 initial + 3 retries = 4 requests, 3 sleeps
            $this->assertCount(4, $this->mock->getRequests());
            $this->assertCount(3, $this->sleeper->sleeps);
        }
    }

    #[Test]
    public function it_wraps_transport_errors(): void
    {
        $this->mock->addException(
            new class ('connection refused') extends \RuntimeException implements \Psr\Http\Client\ClientExceptionInterface {},
        );

        $this->expectException(TransportException::class);
        $this->http->get('/sales');
    }
}

/**
 * Test double that records requested sleeps instead of actually pausing.
 */
final class RecordingSleeper implements Sleeper
{
    /** @var list<int> */
    public array $sleeps = [];

    public function sleep(int $milliseconds): void
    {
        $this->sleeps[] = $milliseconds;
    }
}
