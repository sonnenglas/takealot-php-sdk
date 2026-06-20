<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Balances as BalancesDto;
use Sonnenglas\Takealot\Dto\DisbursementInformation;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Balances;

final class BalancesTest extends TestCase
{
    private MockClient $mock;

    private Balances $balances;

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
        $this->balances = new Balances($http);
    }

    #[Test]
    public function it_gets_disbursement_information_and_hydrates_balances(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'balances' => [
                'current' => 15000.5,
                'available' => 12500,
                'held_back' => 2500.5,
            ],
        ], JSON_THROW_ON_ERROR)));

        $info = $this->balances->get();

        $this->assertInstanceOf(DisbursementInformation::class, $info);
        $this->assertInstanceOf(BalancesDto::class, $info->balances);
        $this->assertSame(15000.5, $info->balances->current);
        $this->assertSame(12500.0, $info->balances->available);
        $this->assertSame(2500.5, $info->balances->heldBack);

        $this->assertStringEndsWith('/balances', (string) $this->mock->getRequests()[0]->getUri());
    }
}
