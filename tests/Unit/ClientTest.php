<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit;

use GuzzleHttp\Psr7\HttpFactory;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Client;
use Sonnenglas\Takealot\Resources\Balances;
use Sonnenglas\Takealot\Resources\Facilities;
use Sonnenglas\Takealot\Resources\Offers;
use Sonnenglas\Takealot\Resources\Returns;
use Sonnenglas\Takealot\Resources\Sales;
use Sonnenglas\Takealot\Resources\SellerResource;
use Sonnenglas\Takealot\Resources\Shipments;
use Sonnenglas\Takealot\Resources\Transactions;

final class ClientTest extends TestCase
{
    private Client $client;

    protected function setUp(): void
    {
        $factory = new HttpFactory();
        $this->client = new Client(
            apiKey: 'key_test',
            httpClient: new MockClient(),
            requestFactory: $factory,
        );
    }

    #[Test]
    public function it_exposes_sales_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Sales::class, $this->client->sales());
        $this->assertSame($this->client->sales(), $this->client->sales());
    }

    #[Test]
    public function it_exposes_offers_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Offers::class, $this->client->offers());
        $this->assertSame($this->client->offers(), $this->client->offers());
    }

    #[Test]
    public function it_exposes_transactions_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Transactions::class, $this->client->transactions());
        $this->assertSame($this->client->transactions(), $this->client->transactions());
    }

    #[Test]
    public function it_exposes_balances_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Balances::class, $this->client->balances());
        $this->assertSame($this->client->balances(), $this->client->balances());
    }

    #[Test]
    public function it_exposes_returns_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Returns::class, $this->client->returns());
        $this->assertSame($this->client->returns(), $this->client->returns());
    }

    #[Test]
    public function it_exposes_shipments_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Shipments::class, $this->client->shipments());
        $this->assertSame($this->client->shipments(), $this->client->shipments());
    }

    #[Test]
    public function it_exposes_facilities_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(Facilities::class, $this->client->facilities());
        $this->assertSame($this->client->facilities(), $this->client->facilities());
    }

    #[Test]
    public function it_exposes_seller_resource_and_memoizes_it(): void
    {
        $this->assertInstanceOf(SellerResource::class, $this->client->seller());
        $this->assertSame($this->client->seller(), $this->client->seller());
    }
}
