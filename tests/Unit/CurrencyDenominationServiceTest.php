<?php

namespace Tests\Unit;

use App\Services\CurrencyDenominationService;
use PHPUnit\Framework\TestCase;

class CurrencyDenominationServiceTest extends TestCase
{
    public function test_it_breaks_down_wireframe_example_change_correctly(): void
    {
        $service = new CurrencyDenominationService();
        $result = $service->breakdown(22.80);

        $this->assertSame(22.80, $result['exact_amount']);
        $this->assertSame(23, $result['rounded_cash_amount']);
        $this->assertSame('1×20 + 1×2 + 1×1', $result['formatted']);
    }

    public function test_it_handles_zero_and_exact_cash_amounts(): void
    {
        $service = new CurrencyDenominationService();

        $this->assertSame('0', $service->breakdown(0)['formatted']);
        $this->assertSame('1×500 + 1×200 + 1×50 + 1×10', $service->breakdown(760)['formatted']);
    }
}
