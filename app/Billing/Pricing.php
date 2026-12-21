<?php

namespace App\Billing;

use Carbon\CarbonImmutable as Date;
use Illuminate\Support\Facades\{Cache, DB};

final class Pricing
{
    public function periods(int $customer, Date $month): array
    {
        return $this->periodsFor([$customer], $month)[$customer] ?? [];
    }

    public function periodsFor(array $ids, Date $month): array
    {
        $end = $month->addMonth()->toDateString();
        $start = $month->toDateString();
        // Include the plan already in force at midnight, plus each later change.
        $opening = DB::table('subscriptions')->whereIn('customer_id', $ids)
            ->where('starts_on', '<=', $start)
            ->selectRaw('customer_id, MAX(starts_on) AS opening_day')->groupBy('customer_id');
        $history = DB::table('subscriptions as s')->leftJoinSub($opening, 'o', 'o.customer_id', '=', 's.customer_id')
            ->whereIn('s.customer_id', $ids)->where('s.starts_on', '<', $end)
            ->where(fn ($q) => $q->whereColumn('s.starts_on','o.opening_day')->orWhere('s.starts_on','>', $start))
            ->select('s.*')->orderBy('s.starts_on')->get()->groupBy('customer_id');
        $result = [];
        $plans = [];
        foreach ($history as $customer => $changes) {
            foreach ($changes as $i => $change) {
                $plan = $plans[$change->plan_id] ??= Cache::remember("pricing:{$change->merchant_id}:{$change->plan_id}", 600,
                    fn () => DB::table('plans')->where('merchant_id', $change->merchant_id)
                        ->where('id', $change->plan_id)->firstOrFail());
                $result[$customer][] = [
                    'start' => max($start, $change->starts_on),
                    'until' => $changes[$i+1]->starts_on ?? $end,
                    'plan' => $plan,
                ];
            }
        }
        return $result;
    }

    // All ranges are half-open. A forecast extrapolates only the active period.
    public function quote(array $periods, array $daily, ?Date $forecastOn = null): array
    {
        $lines = [];
        $base = $extra = $included = 0;
        foreach ($periods as $period) {
            ['start'=>$start, 'until'=>$until, 'plan'=>$plan] = $period;
            $from = Date::parse($start);
            $days = (int) $from->diffInDays(Date::parse($until));
            $length = $from->daysInMonth;
            $fee = intdiv($plan->base_paise * $days + intdiv($length, 2), $length);
            $allowance = intdiv($plan->included_units * $days, $length);
            $units = 0;
            foreach ($daily as $day => $count) {
                if ($day >= $start && $day < $until) {
                    $units += $count;
                }
            }
            if ($forecastOn && $forecastOn->toDateString() >= $start && $forecastOn->toDateString() < $until) {
                $elapsed = 1 + (int) $from->diffInDays($forecastOn->startOfDay());
                $units = intdiv($units * $days + intdiv($elapsed, 2), $elapsed);
            }
            $overage = max(0, $units - $allowance) * $plan->rate_paise;
            $lines[] = compact('start','until','plan','days','units','allowance','fee','overage');
            $base += $fee;
            $extra += $overage;
            $included += $allowance;
        }
        return ['base_paise'=>$base, 'overage_paise'=>$extra, 'total_paise'=>$base+$extra,
            'included_units'=>$included, 'lines'=>$lines];
    }
}
