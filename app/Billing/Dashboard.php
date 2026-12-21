<?php

namespace App\Billing;

use Carbon\CarbonImmutable as Date;
use Illuminate\Support\Facades\DB;

class Dashboard
{
    public function __construct(private Pricing $pricing) {}

    public function read(object $merchant): array
    {
        $today = Date::today();
        $month = $today->startOfMonth();
        $start = $month->toDateString();
        $previous = $month->subMonth();
        $cutoff = $previous->addDays(min($previous->daysInMonth,$today->day)-1)->toDateString();
        $trend = [];
        for ($i=29; $i>=0; $i--) {
            $trend[$today->subDays($i)->toDateString()] = 0;
        }
        $top = $risk = $plans = [];
        $total = $forecast = $allowance = 0;
        $customers = DB::table('customers')->where('merchant_id',$merchant->id);
        foreach ($customers->lazyById(100)->chunk(100) as $batch) {
            $ids = $batch->pluck('id')->all();
            $byCustomer = $this->pricing->periodsFor($ids, $month);
            $daily = DB::table('daily_usage')->whereIn('customer_id',$ids)
                ->whereBetween('day',[min($previous->toDateString(),array_key_first($trend)),$today->toDateString()])
                ->get()->groupBy('customer_id');
            foreach ($batch as $customer) {
                $days = $daily->get($customer->id, collect())->pluck('units','day');
                $current = $days->filter(fn ($n,$day)=>$day >= $start)->all();
                $prior = $days->filter(fn ($n,$day)=>$day >= $previous->toDateString() && $day <= $cutoff)->sum();
                foreach ($days as $day=>$units) {
                    if (isset($trend[$day])) {
                        $trend[$day] += $units;
                    }
                }
                $periods = $byCustomer[$customer->id] ?? [];
                if (!$periods) {
                    continue;
                }
                $name = end($periods)['plan']->name;
                $plans[$name] = ($plans[$name] ?? 0) + 1;
                $quote = $this->pricing->quote($periods,$current,$today);
                $forecast += $quote['overage_paise'];
                $allowance += $quote['included_units'];
                $usage = array_sum($current);
                $total += $usage;
                $row = ['id'=>$customer->id,'name'=>$customer->name,'units'=>$usage,
                    'allowance'=>$quote['included_units']];
                $top[] = $row;
                usort($top,fn ($a,$b)=>($b['units'] <=> $a['units']) ?: ($a['id'] <=> $b['id']));
                $top = array_slice($top,0,5);
                if (2*$usage < $prior) {
                    $risk[] = $row + ['previous_units'=>$prior,'drop_percent'=>round(100*(1-$usage/$prior),2)];
                }
            }
        }
        return ['merchant'=>$merchant->name,'cycle_start'=>$start,'comparison_through'=>$cutoff,
            'units'=>$total,'allowance'=>$allowance,'active_plans'=>$plans,
            'projected_overage_paise'=>$forecast,'top_five'=>$top,'churn_risk'=>$risk,'trend'=>$trend];
    }
}
