<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountDeliveredMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $orderCode;

    /**
     * Create a new message instance.
     */
    public function __construct(public Order $order)
    {
        $this->orderCode = 'ORD-'.str_pad($order->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Netflix Account — {$this->orderCode}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.account-delivered',
            with: ['account' => $this->order->account],
        );
    }
}
