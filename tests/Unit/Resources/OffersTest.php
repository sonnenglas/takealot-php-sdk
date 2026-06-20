<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Offer;
use Sonnenglas\Takealot\Enums\OfferStatus;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Offers;

final class OffersTest extends TestCase
{
    private MockClient $mock;

    private Offers $offers;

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
        $this->offers = new Offers($http);
    }

    #[Test]
    public function it_lists_offers_and_hydrates_dtos(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->offerRow(1), $this->offerRow(2)],
            'count' => 2,
            'continuation_token' => 'next-token',
        ], JSON_THROW_ON_ERROR)));

        $page = $this->offers->list(['status' => 'buyable', 'include_count' => true]);

        $this->assertCount(2, $page->items);
        $this->assertInstanceOf(Offer::class, $page->items[0]);
        $this->assertSame(1, $page->items[0]->offerId);
        $this->assertSame(OfferStatus::Buyable, $page->items[0]->status);
        $this->assertSame('next-token', $page->continuationToken);
        $this->assertSame(2, $page->count);
        $this->assertTrue($page->hasMore());

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('/offers?', $uri);
        $this->assertStringContainsString('status=buyable', $uri);
        $this->assertStringContainsString('include_count=true', $uri);
    }

    #[Test]
    public function it_iterates_across_pages_following_continuation_token(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->offerRow(1)],
            'continuation_token' => 'page-2',
        ], JSON_THROW_ON_ERROR)));
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->offerRow(2)],
        ], JSON_THROW_ON_ERROR)));

        $collected = [];
        foreach ($this->offers->iterate(['limit' => 1]) as $offer) {
            $collected[] = $offer->offerId;
        }

        $this->assertSame([1, 2], $collected);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertStringContainsString('limit=1', (string) $requests[0]->getUri());
        $this->assertStringContainsString('continuation_token=page-2', (string) $requests[1]->getUri());
        $this->assertStringNotContainsString('limit=1', (string) $requests[1]->getUri());
    }

    #[Test]
    public function it_gets_an_offer_by_id(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode($this->offerRow(42), JSON_THROW_ON_ERROR)));

        $offer = $this->offers->getById(42);

        $this->assertInstanceOf(Offer::class, $offer);
        $this->assertSame(42, $offer->offerId);
        $this->assertStringContainsString('/offers/42', (string) $this->mock->getRequests()[0]->getUri());
    }

    #[Test]
    public function it_returns_null_when_offer_by_id_is_not_found(): void
    {
        $this->mock->addResponse(new Response(404, [], '{"message":"Offer not found"}'));

        $this->assertNull($this->offers->getById(999));
    }

    #[Test]
    public function it_gets_an_offer_by_sku_and_encodes_the_path(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode($this->offerRow(7), JSON_THROW_ON_ERROR)));

        $offer = $this->offers->getBySku('SKU ABC/1');

        $this->assertInstanceOf(Offer::class, $offer);
        $this->assertSame(7, $offer->offerId);
        $this->assertStringContainsString('/offers/by_sku/SKU%20ABC%2F1', (string) $this->mock->getRequests()[0]->getUri());
    }

    #[Test]
    public function it_returns_null_when_offer_by_sku_is_not_found(): void
    {
        $this->mock->addResponse(new Response(404, [], ''));

        $this->assertNull($this->offers->getBySku('SKU-MISSING'));
    }

    #[Test]
    public function it_gets_an_offer_by_barcode_and_encodes_the_path(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode($this->offerRow(8), JSON_THROW_ON_ERROR)));

        $offer = $this->offers->getByBarcode('MPTALX 12345678-9');

        $this->assertInstanceOf(Offer::class, $offer);
        $this->assertSame(8, $offer->offerId);
        $this->assertStringContainsString('/offers/by_barcode/MPTALX%2012345678-9', (string) $this->mock->getRequests()[0]->getUri());
    }

    #[Test]
    public function it_returns_null_when_offer_by_barcode_is_not_found(): void
    {
        $this->mock->addResponse(new Response(404, [], ''));

        $this->assertNull($this->offers->getByBarcode('UNKNOWN'));
    }

    /**
     * @return array<string, mixed>
     */
    private function offerRow(int $id): array
    {
        return [
            'offer_id' => $id,
            'tsin_id' => 23456789,
            'sku' => "SKU-{$id}",
            'barcode' => 'MPTALX12345678-9',
            'selling_price' => 345,
            'rrp' => 399,
            'status' => 'buyable',
            'title' => 'Apple iPhone 13 Pro Max',
        ];
    }
}
