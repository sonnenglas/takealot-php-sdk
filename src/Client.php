<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use InvalidArgumentException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Http\Sleeper;
use Sonnenglas\Takealot\Resources\Balances;
use Sonnenglas\Takealot\Resources\Facilities;
use Sonnenglas\Takealot\Resources\Offers;
use Sonnenglas\Takealot\Resources\Returns;
use Sonnenglas\Takealot\Resources\Sales;
use Sonnenglas\Takealot\Resources\SellerResource;
use Sonnenglas\Takealot\Resources\Shipments;
use Sonnenglas\Takealot\Resources\Transactions;

/**
 * Entry point for the Takealot Marketplace API.
 *
 * Construct with your seller API key; the HTTP client and PSR-17 factories are
 * auto-discovered (Guzzle recommended) but can be injected for testing or to
 * use a different PSR-18 client.
 */
final class Client
{
    public const DEFAULT_BASE_URI = 'https://marketplace-api.takealot.com/v1';

    public const VERSION = '1.0.0';

    private readonly HttpClient $http;

    private readonly string $baseUri;

    private ?Sales $sales = null;

    private ?Offers $offers = null;

    private ?Transactions $transactions = null;

    private ?Balances $balances = null;

    private ?Returns $returns = null;

    private ?Shipments $shipments = null;

    private ?Facilities $facilities = null;

    private ?SellerResource $seller = null;

    public function __construct(
        string $apiKey,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?string $baseUri = null,
        int $maxRetries = 3,
        ?Sleeper $sleeper = null,
    ) {
        if ($apiKey === '') {
            throw new InvalidArgumentException('Takealot API key must not be empty');
        }

        $this->baseUri = $baseUri ?? self::DEFAULT_BASE_URI;

        $this->http = new HttpClient(
            apiKey: $apiKey,
            baseUri: $this->baseUri,
            httpClient: $httpClient ?? Psr18ClientDiscovery::find(),
            requestFactory: $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory(),
            userAgent: self::buildUserAgent(),
            maxRetries: $maxRetries,
            sleeper: $sleeper,
        );
    }

    public function sales(): Sales
    {
        return $this->sales ??= new Sales($this->http);
    }

    public function offers(): Offers
    {
        return $this->offers ??= new Offers($this->http);
    }

    public function transactions(): Transactions
    {
        return $this->transactions ??= new Transactions($this->http);
    }

    public function balances(): Balances
    {
        return $this->balances ??= new Balances($this->http);
    }

    public function returns(): Returns
    {
        return $this->returns ??= new Returns($this->http);
    }

    public function shipments(): Shipments
    {
        return $this->shipments ??= new Shipments($this->http);
    }

    public function facilities(): Facilities
    {
        return $this->facilities ??= new Facilities($this->http);
    }

    public function seller(): SellerResource
    {
        return $this->seller ??= new SellerResource($this->http);
    }

    public function getBaseUri(): string
    {
        return $this->baseUri;
    }

    private static function buildUserAgent(): string
    {
        return sprintf('sonnenglas-takealot-php-sdk/%s (PHP/%s)', self::VERSION, PHP_VERSION);
    }
}
