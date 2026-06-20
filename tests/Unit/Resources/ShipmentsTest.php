<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Shipment;
use Sonnenglas\Takealot\Enums\ShipmentType;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Shipments;

final class ShipmentsTest extends TestCase
{
    private MockClient $mock;

    private Shipments $shipments;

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
        $this->shipments = new Shipments($http);
    }

    #[Test]
    public function it_lists_shipments_and_hydrates_dtos(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->shipmentRow(1), $this->shipmentRow(2)],
            'count' => 2,
            'continuation_token' => 'next-token',
        ], JSON_THROW_ON_ERROR)));

        $page = $this->shipments->list(['shipped' => true, 'include_count' => true]);

        $this->assertCount(2, $page->items);
        $this->assertInstanceOf(Shipment::class, $page->items[0]);
        $this->assertSame(1, $page->items[0]->shipmentId);
        $this->assertSame(ShipmentType::Replenishment, $page->items[0]->shipmentType);
        $this->assertSame('next-token', $page->continuationToken);
        $this->assertSame(2, $page->count);
        $this->assertTrue($page->hasMore());

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('/shipments?', $uri);
        $this->assertStringContainsString('shipped=true', $uri);
        $this->assertStringContainsString('include_count=true', $uri);
    }

    #[Test]
    public function it_iterates_across_pages_following_continuation_token(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->shipmentRow(1)],
            'continuation_token' => 'page-2',
        ], JSON_THROW_ON_ERROR)));
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->shipmentRow(2)],
        ], JSON_THROW_ON_ERROR)));

        $collected = [];
        foreach ($this->shipments->iterate(['limit' => 1]) as $shipment) {
            $collected[] = $shipment->shipmentId;
        }

        $this->assertSame([1, 2], $collected);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertStringContainsString('limit=1', (string) $requests[0]->getUri());
        $this->assertStringContainsString('continuation_token=page-2', (string) $requests[1]->getUri());
        $this->assertStringNotContainsString('limit=1', (string) $requests[1]->getUri());
    }

    #[Test]
    public function it_gets_a_shipment_by_id(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode($this->shipmentRow(77), JSON_THROW_ON_ERROR)));

        $shipment = $this->shipments->getById(77);

        $this->assertInstanceOf(Shipment::class, $shipment);
        $this->assertSame(77, $shipment->shipmentId);
        $this->assertStringContainsString('/shipments/77', (string) $this->mock->getRequests()[0]->getUri());
    }

    #[Test]
    public function it_returns_null_when_shipment_by_id_is_not_found(): void
    {
        $this->mock->addResponse(new Response(404, [], '{"message":"Shipment not found"}'));

        $this->assertNull($this->shipments->getById(999));
    }

    /**
     * @return array<string, mixed>
     */
    private function shipmentRow(int $id): array
    {
        return [
            'shipment_id' => $id,
            'reference' => 'PO-2987543-07/12/2025-JHB-1',
            'destination_region' => 'JHB',
            'shipped' => true,
            'purchase_order_number' => 2987543,
            'shipment_type' => 'replenishment',
            'purchase_order_state' => 'shipped',
        ];
    }
}
