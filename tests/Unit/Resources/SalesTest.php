<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Sale;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Sales;

final class SalesTest extends TestCase
{
    private MockClient $mock;

    private Sales $sales;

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
        $this->sales = new Sales($http);
    }

    #[Test]
    public function it_lists_sales_and_hydrates_dtos(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->saleRow(1), $this->saleRow(2)],
            'limit' => 20,
            'count' => 2,
            'continuation_token' => 'next-token',
        ], JSON_THROW_ON_ERROR)));

        $page = $this->sales->list(['order_date__gte' => '2026-06-01', 'include_count' => true]);

        $this->assertCount(2, $page->items);
        $this->assertInstanceOf(Sale::class, $page->items[0]);
        $this->assertSame(1, $page->items[0]->orderItemId);
        $this->assertSame(345, $page->items[0]->sellingPrice);
        $this->assertSame('next-token', $page->continuationToken);
        $this->assertSame(2, $page->count);
        $this->assertTrue($page->hasMore());

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('order_date__gte=2026-06-01', $uri);
        $this->assertStringContainsString('include_count=true', $uri);
    }

    #[Test]
    public function it_hydrates_sales_from_a_partial_fields_subset_without_throwing(): void
    {
        // `fields=sku,quantity` returns rows without the identity columns; the API
        // marks no field required, so the Sale DTO must hydrate them to null.
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [
                ['sku' => 'SKU-1', 'quantity' => 2],
                ['sku' => 'SKU-2', 'quantity' => 4],
            ],
        ], JSON_THROW_ON_ERROR)));

        $page = $this->sales->list(['fields' => 'sku,quantity']);

        $this->assertCount(2, $page->items);
        $this->assertInstanceOf(Sale::class, $page->items[0]);
        $this->assertNull($page->items[0]->orderId);
        $this->assertNull($page->items[0]->orderItemId);
        $this->assertSame('SKU-1', $page->items[0]->sku);
        $this->assertSame(2, $page->items[0]->quantity);
    }

    #[Test]
    public function it_normalises_missing_continuation_token_to_null(): void
    {
        $this->mock->addResponse(new Response(200, [], '{"items":[],"limit":20}'));

        $page = $this->sales->list();

        $this->assertNull($page->continuationToken);
        $this->assertNull($page->count);
        $this->assertFalse($page->hasMore());
    }

    #[Test]
    public function it_iterates_across_pages_following_continuation_token(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->saleRow(1)],
            'continuation_token' => 'page-2',
        ], JSON_THROW_ON_ERROR)));
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->saleRow(2)],
        ], JSON_THROW_ON_ERROR)));

        $collected = [];
        foreach ($this->sales->iterate(['limit' => 1]) as $sale) {
            $collected[] = $sale->orderItemId;
        }

        $this->assertSame([1, 2], $collected);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        // Page 1 carries the user params; page 2 carries ONLY the continuation token.
        $this->assertStringContainsString('limit=1', (string) $requests[0]->getUri());
        $this->assertStringContainsString('continuation_token=page-2', (string) $requests[1]->getUri());
        $this->assertStringNotContainsString('limit=1', (string) $requests[1]->getUri());
    }

    /**
     * @return array<string, mixed>
     */
    private function saleRow(int $id): array
    {
        return [
            'order_item_id' => $id,
            'order_id' => 9000 + $id,
            'order_date' => '2026-06-15T14:30:00+02:00',
            'sale_status' => 'Shipped',
            'offer_id' => 123456,
            'tsin_id' => 23456789,
            'sku' => "SKU-{$id}",
            'selling_price' => 345,
            'quantity' => 2,
            'success_fee' => 5.0,
            'fulfillment_fee' => 7.25,
            'courier_collection_fee' => 3.5,
            'total_fees' => 15.75,
            'sales_region' => 'JHB',
            'stock_source_region' => 'CPT',
        ];
    }
}
