<?php

namespace App\Jobs;

use App\Mail\AccountDeliveredMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendAccountDeliveryJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before each retry.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300];

    /**
     * Delete the job when the order no longer exists.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(public Order $order) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $account = $this->order->account;

        if ($this->order->status !== 'processing' || ! $account) {
            return;
        }

        if ($account->expires_at->isPast()) {
            $this->fail('The account expired before the delivery email was sent.');

            return;
        }

        Mail::to($this->order->email)->send(new AccountDeliveredMail($this->order));

        $this->order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'delivery_failed_at' => null,
        ]);
    }

    /**
     * Record that the email could not be sent so an admin can resend it.
     */
    public function failed(?Throwable $exception): void
    {
        Order::whereKey($this->order->id)
            ->where('status', 'processing')
            ->update(['delivery_failed_at' => now()]);
    }
}
