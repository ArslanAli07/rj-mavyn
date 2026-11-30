<?php

use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('platform:payments:reconcile {--limit=50}', function (PaymentService $payments) {
    if (! Schema::hasTable('gateway_payment_attempts')) {
        $this->error('Apply gateway payment migrations first.');

        return 1;
    }
    $this->line(json_encode($payments->processDue((int) $this->option('limit')), JSON_THROW_ON_ERROR));

    return 0;
})->purpose('Process durable gateway initiation, reconciliation and refund operations');

/*
 * Scheduled tasks. The host runs one cron, every minute: `php artisan schedule:run`.
 *
 * Every task is a Schedule::call() that runs the Artisan command inside the scheduler's own PHP process.
 * Schedule::command() would start each task as a separate program through proc_open(), which shared hosts
 * such as Hostinger disable, so those tasks would silently never run (no order emails, no payment checks).
 * Order matters: emails are queued, payments reconciled, then the queue worker sends this minute's emails.
 */
$inProcess = function (string $name, string $command, array $options = []) {
    return Schedule::call(fn () => Artisan::call($command, $options))->name($name);
};

$inProcess('media-reconcile', 'media:reconcile', ['--apply' => true])->hourly()->withoutOverlapping();
$inProcess('notifications-dispatch', 'notifications:dispatch')->everyMinute()->withoutOverlapping();
$inProcess('payments-reconcile', 'platform:payments:reconcile')->everyMinute()->withoutOverlapping();
// Drains the queues, order emails first (their own queue), then everything else such as image thumbnails; stops
// when empty or after 50 seconds, before the next tick. The lock expires after 5 minutes so a killed worker can
// never block the queue for good.
$queues = collect([config('notifications.queue'), config('queue.connections.'.config('queue.default').'.queue', 'default')])
    ->filter()->unique()->implode(',');
$inProcess('queue-worker', 'queue:work', ['--queue' => $queues, '--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3, '--sleep' => 1])
    ->everyMinute()
    ->withoutOverlapping(5);
