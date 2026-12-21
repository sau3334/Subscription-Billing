<?php

namespace Tests\Unit;

use App\Billing\Pricing;
use Carbon\CarbonImmutable as Date;
use PHPUnit\Framework\TestCase;

class PricingTest extends TestCase
{
    private function period(string $start, string $until, int $rate = 4): array
    {
        $plan = (object)['base_paise'=>1001,'included_units'=>101,'rate_paise'=>$rate];
        return compact('start','until','plan');
    }

    public function test_zero_exact_and_one_above_allowance(): void
    {
        $periods = [$this->period('2024-04-01','2024-05-01')];
        foreach ([0=>1001,101=>1001,102=>1005] as $units=>$total) {
            $this->assertSame($total,(new Pricing)->quote($periods,['2024-04-08'=>$units])['total_paise']);
        }
    }

    public function test_midcycle_rounding_and_boundaries(): void
    {
        $periods = [$this->period('2024-04-16','2024-05-01')];
        $q = (new Pricing)->quote($periods,['2024-04-15'=>400,'2024-04-16'=>51,'2024-05-01'=>200]);
        $this->assertSame(501,$q['base_paise']);
        $this->assertSame(50,$q['included_units']);
        $this->assertSame(505,$q['total_paise']);
    }

    public function test_forecast_keeps_past_charges_and_projects_only_active_days(): void
    {
        $periods = [$this->period('2024-04-01','2024-04-16'),$this->period('2024-04-16','2024-05-01',7)];
        $q = (new Pricing)->quote($periods,['2024-04-15'=>52,'2024-04-16'=>20],Date::parse('2024-04-20'));
        $this->assertSame(2*4+10*7,$q['overage_paise']);
    }
}
