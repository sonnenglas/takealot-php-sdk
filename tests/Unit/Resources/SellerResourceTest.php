<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Seller;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\SellerResource;

final class SellerResourceTest extends TestCase
{
    private MockClient $mock;

    private SellerResource $seller;

    protected function setUp(): void
    {
        $this->mock = new MockClient();
        $factory = new HttpFactory();
        $http = new HttpClient(
            apiKey: 'key_test',
            baseUri: 'https://marketplace-api.takealot.com/v1',
            httpClient: $this->mock,
            requestFactory: $factory,
        );
        $this->seller = new SellerResource($http);
    }

    #[Test]
    public function it_gets_the_seller_and_hydrates_the_dto(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'seller_id' => 12345,
            'display_name' => 'Tech Gadgets Store',
            'legal_name' => 'Tech Gadgets (Pty) Ltd',
            'countries' => ['ZA', 'NA'],
            'warehouses' => [
                ['seller_warehouse_id' => 1234, 'name' => 'Main DC', 'region' => 'CPT'],
            ],
        ], JSON_THROW_ON_ERROR)));

        $seller = $this->seller->get(['expands' => 'warehouses']);

        $this->assertInstanceOf(Seller::class, $seller);
        $this->assertSame(12345, $seller->sellerId);
        $this->assertSame('Tech Gadgets Store', $seller->displayName);
        $this->assertSame(['ZA', 'NA'], $seller->countries);
        $this->assertCount(1, $seller->warehouses);

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('/seller', $uri);
        $this->assertStringContainsString('expands=warehouses', $uri);
    }
}
