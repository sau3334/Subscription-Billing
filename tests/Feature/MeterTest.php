<?php

namespace Tests\Feature;

use App\Jobs\MeterMonth;
use Carbon\CarbonImmutable as Date;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Queue};
use Tests\TestCase;

class MeterTest extends TestCase
{
    use RefreshDatabase;

    private array $event = ['customer_id'=>1,'event_id'=>'call_1','day'=>'2024-03-10','units'=>17];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Date::parse('2024-03-10 12:00'));
        $this->seed();
        $this->withToken('demo-1');
    }

    public function test_retry_conflict_validation_and_isolation(): void
    {
        $id = $this->postJson('/usage',$this->event)->assertCreated()->json('id');
        $this->postJson('/usage',$this->event)->assertOk()->assertJsonPath('id',$id);
        $this->postJson('/usage',['units'=>20]+$this->event)->assertStatus(409);
        $this->assertDatabaseCount('usage_events', 7*39-14+1);
        foreach ([['units'=>0],['day'=>'2024-02-20'],['day'=>'2024-03-11']] as $change) {
            $this->postJson('/usage',$change+['event_id'=>'fresh']+$this->event)->assertUnprocessable();
        }
        $this->postJson('/usage',['customer_id'=>7]+$this->event)->assertNotFound();
        $this->getJson('/merchants/2/dashboard')->assertNotFound();
        $this->postJson('/customers/1/plan',['plan_id'=>3])->assertNotFound();
        $this->withToken('invalid')->getJson('/merchants/1/dashboard')->assertUnauthorized();
    }

    public function test_rollup_overwrites_and_closed_month_is_billed_once(): void
    {
        $this->artisan('meter:run')->assertSuccessful();
        $key = ['customer_id'=>1,'day'=>'2024-03-10'];
        $before = DB::table('daily_usage')->where($key)->value('units');
        $this->assertGreaterThan(0,$before);
        $this->postJson('/usage',$this->event)->assertCreated();
        $this->artisan('meter:run')->assertSuccessful();
        $this->artisan('meter:run')->assertSuccessful();
        $this->assertDatabaseHas('daily_usage',$key+['units'=>$before+17]);
        $this->assertDatabaseCount('invoices',7);
        $this->assertDatabaseMissing('invoices',['cycle_start'=>'2024-03-01']);
        $this->getJson('/merchants/1/invoices')->assertJsonPath('total',6);
        $invoice = DB::table('invoices')->where('customer_id',1)->first();
        $lines = json_decode($invoice->breakdown)->lines;
        $this->assertSame([15,14],array_column($lines,'days'));
        $this->assertSame(15517+43448+($lines[0]->units-1551)*10,$invoice->total_paise);
        $this->travelTo(Date::parse('2024-04-01'));
        $this->postJson('/usage',$this->event)->assertOk();
    }

    public function test_dashboard_and_same_day_changes(): void
    {
        $this->artisan('meter:run')->assertSuccessful();
        $data = $this->getJson('/merchants/1/dashboard')->assertOk()->assertJsonCount(5,'top_five')
            ->assertJsonCount(30,'trend')->assertJsonPath('top_five.0.id',1)->json();
        $this->assertSame([4,5],array_column($data['churn_risk'],'id'));
        $this->assertGreaterThan(0,$data['projected_overage_paise']);
        $this->postJson('/customers/2/plan',['plan_id'=>2])->assertOk();
        $this->postJson('/customers/2/plan',['plan_id'=>2])->assertOk();
        $this->assertDatabaseCount('subscriptions',9);
        $this->postJson('/customers/2/plan',['plan_id'=>1])->assertOk();
        $this->assertDatabaseCount('subscriptions',8);
    }

    public function test_strict_churn_threshold_and_zero_usage(): void
    {
        foreach (['2024-02-01'=>100,'2024-03-01'=>50] as $day=>$units) {
            DB::table('daily_usage')->insert(['customer_id'=>1,'day'=>$day,'units'=>$units]);
        }
        $this->getJson('/merchants/1/dashboard')->assertJsonCount(0,'churn_risk');
        DB::table('daily_usage')->where('day','2024-03-01')->delete();
        $this->getJson('/merchants/1/dashboard')->assertJsonPath('churn_risk.0.drop_percent',100);
    }

    public function test_jobs_are_bounded(): void
    {
        Queue::fake();
        DB::table('customers')->insert(array_fill(0,100,['merchant_id'=>1,'name'=>'Test']));
        $this->artisan('meter:run 2024-02')->assertSuccessful();
        Queue::assertPushed(MeterMonth::class,2);
        Queue::assertPushed(MeterMonth::class,fn ($job)=>count($job->customerIds)===7);
    }

    public function test_rate_limit_is_per_merchant(): void
    {
        for ($i=0; $i<120; $i++) {
            $this->postJson('/usage',$this->event)->assertSuccessful();
        }
        $this->postJson('/usage',$this->event)->assertStatus(429);
        $this->withToken('demo-2')->postJson('/usage',['customer_id'=>7]+$this->event)->assertCreated();
    }
}
