<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Enums;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Enums\Region;

final class RegionTest extends TestCase
{
    #[Test]
    public function it_round_trips_every_value(): void
    {
        $this->assertSame('CPT', Region::Cpt->value);
        $this->assertSame('JHB', Region::Jhb->value);
        $this->assertSame('DBN', Region::Dbn->value);

        $this->assertSame(Region::Cpt, Region::from('CPT'));
        $this->assertSame(Region::Jhb, Region::from('JHB'));
        $this->assertSame(Region::Dbn, Region::from('DBN'));
    }

    #[Test]
    public function try_from_returns_null_for_unknown_value(): void
    {
        $this->assertNull(Region::tryFrom('XXX'));
    }
}
