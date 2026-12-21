<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->char('key_hash', 64)->unique();
        });
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained();
            $t->string('name');
            $t->enum('cycle', ['monthly'])->default('monthly');
            $t->unsignedBigInteger('base_paise');
            $t->unsignedBigInteger('included_units');
            $t->unsignedBigInteger('rate_paise');
            $t->unique(['merchant_id','id']);
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained();
            $t->string('name');
            $t->unique(['merchant_id','id']);
        });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->unsignedBigInteger('merchant_id');
            $t->unsignedBigInteger('customer_id');
            $t->unsignedBigInteger('plan_id');
            $t->date('starts_on');
            $t->primary(['customer_id','starts_on']);
            foreach (['customer_id'=>'customers','plan_id'=>'plans'] as $key=>$table) {
                $t->foreign(['merchant_id',$key])->references(['merchant_id','id'])->on($table);
            }
        });
        Schema::create('usage_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained();
            $t->string('event_id', 80);
            $t->date('day');
            $t->unsignedInteger('units');
            $t->unique(['customer_id','event_id']);
            $t->index(['customer_id','day','units']);
        });
        Schema::create('daily_usage', function (Blueprint $t) {
            $t->foreignId('customer_id')->constrained();
            $t->date('day');
            $t->unsignedBigInteger('units');
            $t->primary(['customer_id','day']);
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained();
            $t->date('cycle_start');
            $t->unsignedBigInteger('total_paise');
            $t->json('breakdown');
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['customer_id','cycle_start']);
        });
    }

    public function down(): void
    {
        foreach (['invoices','daily_usage','usage_events','subscriptions','customers','plans','merchants'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
