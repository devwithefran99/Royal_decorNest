<?php

use App\Exceptions\ShopRuleException;
use App\Services\CourierPayments;
use App\Services\CourierService;
use App\Services\Steadfast;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('courier:check', function (CourierService $courier, CourierPayments $payments) {
    $this->info("Steadfast answered about {$courier->checkAll()} parcels.");

    try {
        $payments->readBalance();
    } catch (ShopRuleException $e) {
        $this->warn($e->getMessage());
    }
})->purpose('Ask Steadfast where the parcels are');

Artisan::command('courier:payments', function (CourierPayments $payments) {
    try {
        $this->info("{$payments->read()} payments read.");
    } catch (ShopRuleException $e) {
        $this->warn($e->getMessage());
    }
})->purpose('Read what Steadfast paid');

Schedule::command('courier:payments')
    ->everySixHours(20)
    ->when(fn (): bool => app(Steadfast::class)->hasKeys())
    ->withoutOverlapping(55);

Schedule::command('courier:check')
    ->hourly()
    ->when(fn (): bool => app(Steadfast::class)->hasKeys())
    ->withoutOverlapping(55);
