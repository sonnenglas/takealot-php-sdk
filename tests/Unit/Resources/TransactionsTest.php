<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Transaction;
use Sonnenglas\Takealot\Enums\TransactionType;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Transactions;

final class TransactionsTest extends TestCase
{
    private MockClient $mock;

    private Transactions $transactions;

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
        $this->transactions = new Transactions($http);
    }

    #[Test]
    public function it_lists_transactions_and_hydrates_dtos_with_references(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->transactionRow(1), $this->transactionRow(2)],
            'count' => 2,
            'continuation_token' => 'next-token',
        ], JSON_THROW_ON_ERROR)));

        $page = $this->transactions->list(['created_at__gte' => '2026-06-01', 'include_count' => true]);

        $this->assertCount(2, $page->items);
        $this->assertInstanceOf(Transaction::class, $page->items[0]);
        $this->assertSame(1, $page->items[0]->transactionId);
        $this->assertSame(TransactionType::ChargeSubscriptionFee, $page->items[0]->transactionType);
        $this->assertNotNull($page->items[0]->references);
        $this->assertSame(9876543, $page->items[0]->references->orderId);
        $this->assertSame('next-token', $page->continuationToken);
        $this->assertSame(2, $page->count);
        $this->assertTrue($page->hasMore());

        $uri = (string) $this->mock->getRequests()[0]->getUri();
        $this->assertStringContainsString('/transactions?', $uri);
        $this->assertStringContainsString('created_at__gte=2026-06-01', $uri);
        $this->assertStringContainsString('include_count=true', $uri);
    }

    #[Test]
    public function it_iterates_across_pages_following_continuation_token(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->transactionRow(1)],
            'continuation_token' => 'page-2',
        ], JSON_THROW_ON_ERROR)));
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'items' => [$this->transactionRow(2)],
        ], JSON_THROW_ON_ERROR)));

        $collected = [];
        foreach ($this->transactions->iterate(['limit' => 1]) as $transaction) {
            $collected[] = $transaction->transactionId;
        }

        $this->assertSame([1, 2], $collected);

        $requests = $this->mock->getRequests();
        $this->assertCount(2, $requests);
        $this->assertStringContainsString('limit=1', (string) $requests[0]->getUri());
        $this->assertStringContainsString('continuation_token=page-2', (string) $requests[1]->getUri());
        $this->assertStringNotContainsString('limit=1', (string) $requests[1]->getUri());
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionRow(int $id): array
    {
        return [
            'transaction_id' => $id,
            'transaction_type' => 'charge-subscription-fee',
            'amount_incl_vat' => 115,
            'vat_multiplier' => 0.15,
            'created_at' => '2024-01-15T12:34:56+02:00',
            'references' => [
                'order_id' => 9876543,
                'offer_id' => 123456,
            ],
        ];
    }
}
