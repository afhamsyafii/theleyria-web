<?php

use App\Services\Communications\DeliveryMaintenance;
use App\Services\Communications\WorkflowCommunications;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('communications:dispatch', function () {
    $this->info('Eligible records recovered: '.app(DeliveryMaintenance::class)->dispatch());
})->purpose('Recover durable communication outbox records without sending in this process');
Artisan::command('communications:remind', function () {
    $this->info('Reminder events recorded: '.app(WorkflowCommunications::class)->reminders());
})->purpose('Record assigned staff reminders using Malaysia dates; never contact customers');
Artisan::command('communications:prune', function () {
    $this->info('Expired encrypted snapshots redacted: '.app(DeliveryMaintenance::class)->prune());
})->purpose('Apply configured retention to terminal communication snapshots only');
Schedule::command('communications:dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('communications:remind')->hourly()->timezone('Asia/Kuala_Lumpur')->withoutOverlapping();
Schedule::command('communications:prune')->dailyAt('03:00')->timezone('Asia/Kuala_Lumpur')->withoutOverlapping();
