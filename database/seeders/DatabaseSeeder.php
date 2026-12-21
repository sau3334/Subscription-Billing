<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable as Date;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $today = Date::today();
        $month = $today->startOfMonth();
        $prior = $month->subMonth();
        foreach ([1=>'Acme Corp',2=>'Pine Works'] as $id=>$name) {
            DB::table('merchants')->insert(['id'=>$id,'name'=>$name,'key_hash'=>hash('sha256',"demo-$id")]);
        }
        foreach ([[1,1,'Starter',30000,3000,10],[2,1,'Growth',90000,12000,6],[3,2,'Solo',15000,500,12]] as $p) {
            DB::table('plans')->insert(array_combine(['id','merchant_id','name','base_paise','included_units','rate_paise'],$p));
        }
        $names = ['Beta Retail','Craft Foods','Delta Mart','Nova Traders','QuickMart','Lotus Labs','Pine Studio'];
        foreach ($names as $i=>$name) {
            $id = $i+1;
            $tenant = $id===7 ? 2 : 1;
            DB::table('customers')->insert(['id'=>$id,'merchant_id'=>$tenant,'name'=>$name]);
            $key = ['customer_id'=>$id,'merchant_id'=>$tenant];
            $first = $id===6 ? $prior->addDays(14) : $prior;
            DB::table('subscriptions')->insert($key+['plan_id'=>$id===7 ? 3 : 1,'starts_on'=>$first->toDateString()]);
            if ($id===1) {
                DB::table('subscriptions')->insert($key+['plan_id'=>2,'starts_on'=>$prior->addDays(15)->toDateString()]);
            }
            $rows = [];
            for ($day=$first; $day<=$today; $day=$day->addDay()) {
                $units = ($day < $month ? 190 : [560,320,205,36,23,117,800][$i]) + ($day->day*17+$id*13)%43;
                $rows[] = ['customer_id'=>$id,'day'=>$day->toDateString(),'event_id'=>'seed-'.$day->toDateString(),'units'=>$units];
            }
            DB::table('usage_events')->insert($rows);
        }
    }
}
