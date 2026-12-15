<?php

use App\Actions\CancelTicketOrder;
use App\Models\TicketOrder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tickets:expire', function () {
    $cancel = app(CancelTicketOrder::class);
    TicketOrder::where('status', 'pending')->where('expires_at', '<=', now())
        ->eachById(fn ($order) => $cancel->handle($order, true));
})->purpose('Release expired ticket reservations')->everyMinute();
