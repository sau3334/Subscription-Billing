<?php

namespace App\Jobs;

use App\Billing\Pricing;
use Carbon\CarbonImmutable as Date;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class MeterMonth implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 5;

    public function __construct(public string $start, public array $customerIds) {}

    public static function enqueue(Date $month): void
    {
        DB::table('customers')->select('id')->chunkById(100, function ($rows) use ($month) {
            self::dispatch($month->startOfMonth()->toDateString(), $rows->pluck('id')->all());
        });
    }

    public function handle(Pricing $pricing): void
    {
        $month = Date::parse($this->start);
        $end = $month->addMonth();
        foreach ($this->customerIds as $customer) {
            DB::transaction(function () use ($customer, $month, $end, $pricing) {
                DB::table('customers')->where('id', $customer)->lockForUpdate()->firstOrFail();
                $key = ['customer_id'=>$customer, 'cycle_start'=>$this->start];
                $closed = $end <= Date::today();
                if ($closed && DB::table('invoices')->where($key)->exists()) {
                    return;
                }

                // The covering index streams the sum. At most 31 rows reach PHP.
                $daily = DB::table('usage_events')->where('customer_id', $customer)
                    ->where('day', '>=', $this->start)->where('day', '<', $end->toDateString())
                    ->selectRaw('customer_id, day, SUM(units) AS units')
                    ->groupBy('customer_id','day')->get();
                DB::table('daily_usage')->upsert($daily->map(fn ($row)=>(array) $row)->all(),
                    ['customer_id','day'], ['units']);

                if ($closed && ($periods = $pricing->periods($customer, $month))) {
                    $quote = $pricing->quote($periods, $daily->pluck('units','day')->all());
                    DB::table('invoices')->insert($key + [
                        'total_paise'=>$quote['total_paise'],
                        'breakdown'=>json_encode($quote, JSON_THROW_ON_ERROR),
                    ]);
                }
            }, 3);
        }
    }
}
