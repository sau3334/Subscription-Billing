<?php

namespace App\Http\Controllers;

use App\Billing\Dashboard;
use Carbon\CarbonImmutable as Date;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MeterController
{
    public function usage(Request $request)
    {
        $data = $request->validate([
            'customer_id'=>'required|integer|min:1',
            'event_id'=>'required|string|max:80|regex:/^[a-z0-9_-]+$/D',
            'day'=>'required|date_format:Y-m-d',
            'units'=>'required|integer|between:1,1000000',
        ]);
        $tenant = $request->attributes->get('tenant')->id;
        $customer = (int)$data['customer_id'];
        try {
            return DB::transaction(function () use ($tenant, $customer, $data) {
                // Concurrent writes share this lock. Month close takes it exclusively.
                DB::table('customers')->where('id',$customer)->where('merchant_id',$tenant)
                    ->sharedLock()->firstOrFail();
                $today = Date::today();
                if ($data['day'] < $today->startOfMonth()->toDateString() || $data['day'] > $today->toDateString()) {
                    return $this->replay($tenant, $data);
                }
                abort_unless(DB::table('subscriptions')->where('customer_id',$customer)
                    ->where('starts_on','<=',$data['day'])->exists(), 422, 'No active subscription for this day.');
                $id = DB::table('usage_events')->insertGetId($data);
                return response()->json(['id'=>$id,'duplicate'=>false], 201);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return $this->replay($tenant, $data);
        }
    }

    private function replay(int $tenant, array $data)
    {
        $row = DB::table('usage_events as e')->join('customers as c','c.id','=','e.customer_id')
            ->where('c.merchant_id',$tenant)->where('e.customer_id',$data['customer_id'])
            ->where('e.event_id',$data['event_id'])->select('e.*')->first();
        abort_unless($row, 422, 'New events must be in the current month through today.');
        abort_if($row->day !== $data['day'] || $row->units != $data['units'], 409, 'Event ID already used with different data.');
        return ['id'=>$row->id,'duplicate'=>true];
    }

    public function change(Request $request, int $customer)
    {
        $tenant = $request->attributes->get('tenant')->id;
        $plan = (int)$request->validate(['plan_id'=>'required|integer|min:1'])['plan_id'];
        return DB::transaction(function () use ($customer,$tenant,$plan) {
            DB::table('customers')->where('merchant_id',$tenant)->where('id',$customer)->lockForUpdate()->firstOrFail();
            DB::table('plans')->where('merchant_id',$tenant)->where('id',$plan)->firstOrFail();
            $history = DB::table('subscriptions')->where('customer_id',$customer);
            $date = Date::today()->toDateString();
            $previous = (clone $history)->where('starts_on','<',$date)->orderByDesc('starts_on')->value('plan_id');
            $history->where('starts_on',$date)->delete();
            if ($previous != $plan) {
                DB::table('subscriptions')->insert(['merchant_id'=>$tenant,'customer_id'=>$customer,
                    'plan_id'=>$plan,'starts_on'=>$date]);
            }
            return ['customer_id'=>$customer,'plan_id'=>$plan,'effective_on'=>$date];
        }, 3);
    }

    public function dashboard(Request $request, Dashboard $dashboard)
    {
        return $dashboard->read($request->attributes->get('tenant'));
    }

    public function invoices(Request $request)
    {
        return DB::table('invoices as i')->join('customers as c','c.id','=','i.customer_id')
            ->where('c.merchant_id',$request->attributes->get('tenant')->id)
            ->select('i.*','c.name')->orderByDesc('i.id')->paginate(20)
            ->through(function ($row) {
                $row->breakdown = json_decode($row->breakdown);
                return $row;
            });
    }
}
