<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use VendorName\MultiPayment\Events\PaymentSuccess;
use VendorName\MultiPayment\Events\PaymentFailed;
use App\Listeners\SendPaymentReceipt;
use App\Listeners\AlertSupportTeam;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        PaymentSuccess::class => [
            SendPaymentReceipt::class,
        ],
        PaymentFailed::class => [
            AlertSupportTeam::class,
        ],
    ];
}
