<?php

namespace App\Services;

use App\Jobs\SendAccountDeliveryJob;
use App\Models\Account;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class AccountDeliveryService
{
    /**
     * Assign an account to a processing order and queue the email that delivers it.
     *
     * An account assigned earlier is reused while it is still valid long enough.
     */
    public function deliver(Order $order): bool
    {
        $assigned = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::lockForUpdate()->find($order->id);

            if (! $lockedOrder || $lockedOrder->status !== 'processing') {
                return false;
            }

            $account = $lockedOrder->account;

            if (! $account || ! $account->isValidForDelivery()) {
                $account = Account::deliverable()->lockForUpdate()->first();

                if (! $account) {
                    return false;
                }

                $account->update(['status' => 'used']);
            }

            $lockedOrder->update(['account_id' => $account->id, 'delivery_failed_at' => null]);

            return true;
        }, attempts: 3);

        if ($assigned) {
            SendAccountDeliveryJob::dispatch($order);
        }

        return $assigned;
    }

    /**
     * Deliver accounts to waiting orders, oldest first, until the stock runs out.
     */
    public function deliverPending(): int
    {
        $delivered = 0;

        $orders = Order::notDelivered()
            ->where('auto_deliver', true)
            ->whereNull('account_id')
            ->lazyById(100);

        foreach ($orders as $order) {
            if ($this->deliver($order)) {
                $delivered++;
            } elseif (Account::deliverable()->doesntExist()) {
                break;
            }
        }

        return $delivered;
    }
}
