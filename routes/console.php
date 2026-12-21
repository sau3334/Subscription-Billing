<?php

use App\Jobs\MeterMonth;
use Carbon\CarbonImmutable as Date;
use Illuminate\Support\Facades\{Artisan, Schedule};

Artisan::command('meter:run {month?}', function () {
    $month = $this->argument('month');
    $current = Date::today()->startOfMonth();
    if ($month && (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month) || $month > $current->format('Y-m'))) {
        $this->error('Use YYYY-MM, current or earlier.');
        return 1;
    }
    foreach ($month ? [Date::parse($month.'-01')] : [$current->subMonth(), $current] as $start) {
        MeterMonth::enqueue($start);
        $this->info('Dispatched '.$start->format('Y-m'));
    }
});

Schedule::command('meter:run')->dailyAt('00:10');
Schedule::call(fn () => MeterMonth::enqueue(Date::today()))->hourlyAt(30);
