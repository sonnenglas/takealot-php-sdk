<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\SellerReturn;
use Sonnenglas\Takealot\Enums\ReturnReason;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Returns;

final class ReturnsTest extends TestCase
{
    private MockClient $mock;

    private Returns $returns;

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
        $this->returns = new Returns($http);
    }

    #[Test]
    public function it_lists_returns_and_hydrates_dtos(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->returnRow(1), $this->returnRow(2)],
            'count' => 2,
            'continuation_token' => 'next-token',
        ], JSON_THROW_ON_ERROR)));

        $page = $this->returns->list(['order_id' => 9876543, 'include_count' => true]);

        $this->assertCount(2, $page->items);
        $this->assertInstanceOf(SellerReturn::class, $page->items[0]);
        $this->assertSame(1, $page->items[0]->sellerReturnId);
        $this->assertSame(ReturnReason::DefectiveOrDamaged, $page->items[0]->returnReason);
        $this->assertSame('next-token', $page->continuationToken);
        $this->assertSame(2, $page->count);
        $this->assertTrue($page->hasMore());

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('/returns?', $uri);
        $this->assertStringContainsString('order_id=9876543', $uri);
        $this->assertStringContainsString('include_count=true', $uri);
    }

    #[Test]
    public function it_iterates_across_pages_following_continuation_token(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->returnRow(1)],
            'continuation_token' => 'page-2',
        ], JSON_THROW_ON_ERROR)));
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->returnRow(2)],
        ], JSON_THROW_ON_ERROR)));

        $collected = [];
        foreach ($this->returns->iterate(['limit' => 1]) as $return) {
            $collected[] = $return->sellerReturnId;
        }

        $this->assertSame([1, 2], $collected);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertStringContainsString('limit=1', (string) $requests[0]->getUri());
        $this->assertStringContainsString('continuation_token=page-2', (string) $requests[1]->getUri());
        $this->assertStringNotContainsString('limit=1', (string) $requests[1]->getUri());
    }

    #[Test]
    public function it_gets_a_return_by_id(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode($this->returnRow(55), JSON_THROW_ON_ERROR)));

        $return = $this->returns->getById(55);

        $this->assertInstanceOf(SellerReturn::class, $return);
        $this->assertSame(55, $return->sellerReturnId);
        $this->assertStringContainsString('/returns/55', (string) $this->mock->getRequests()[0]->getUri());
    }

    #[Test]
    public function it_returns_null_when_return_by_id_is_not_found(): void
    {
        $this->mock->addResponse(new Response(404, [], '{"message":"Return not found"}'));

        $this->assertNull($this->returns->getById(999));
    }

    /**
     * @return array<string, mixed>
     */
    private function returnRow(int $id): array
    {
        return [
            'seller_return_id' => $id,
            'order_id' => 9876543,
            'offer_id' => 123456,
            'sku' => "SKU-{$id}",
            'return_region' => 'JHB',
            'quantity' => 1,
            'return_date' => '2024-05-15',
            'return_reason' => 'defective_or_damaged',
        ];
    }
}
