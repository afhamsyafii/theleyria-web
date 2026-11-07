<?php

namespace App\Jobs;

use App\Services\Communications\DeliveryRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class DeliverCommunication implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public int $deliveryId)
    {
        $this->timeout = (int) config('communications.timeout', 30);
        $this->onConnection(config('communications.queue_connection'));
        $this->onQueue(config('communications.queue'));
        $this->afterCommit();
    }

    public function handle(): void
    {
        try {
            app(DeliveryRunner::class)->run($this->deliveryId);
        } catch (\Throwable) {
            Log::warning('Communication worker deferred for review', ['delivery_id' => $this->deliveryId]);
        }
    }
}
