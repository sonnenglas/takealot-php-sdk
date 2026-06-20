<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Resources;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\EnabledRegion;
use Sonnenglas\Takealot\Dto\EnabledRegions;
use Sonnenglas\Takealot\Http\HttpClient;
use Sonnenglas\Takealot\Resources\Facilities;

final class FacilitiesTest extends TestCase
{
    private MockClient $mock;

    private Facilities $facilities;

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
        $this->facilities = new Facilities($http);
    }

    #[Test]
    public function it_gets_enabled_regions_and_hydrates_them(): void
    {
        $this->mock->addResponse(new Response(200, [], (string) json_encode([
            'regions' => [
                ['id' => 1, 'code' => 'CPT'],
                ['id' => 2, 'code' => 'JHB'],
            ],
        ], JSON_THROW_ON_ERROR)));

        $enabled = $this->facilities->enabledRegions();

        $this->assertInstanceOf(EnabledRegions::class, $enabled);
        $this->assertCount(2, $enabled->regions);
        $this->assertInstanceOf(EnabledRegion::class, $enabled->regions[0]);
        $this->assertSame('CPT', $enabled->regions[0]->code);
        $this->assertSame('JHB', $enabled->regions[1]->code);

        $this->assertStringEndsWith('/facilities/get_enabled_regions', (string) $this->mock->getRequests()[0]->getUri());
    }
}
