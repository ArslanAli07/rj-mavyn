<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/** Staff copy of a paid order, sent to each address in the admin_order_emails setting. */
class AdminNewOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public ?string $messageId = null) {}

    public function headers(): Headers
    {
        return new Headers(messageId: $this->messageId);
    }

    public function envelope(): Envelope
    {
        $customer = (string) $this->order->customer_email;

        return new Envelope(
            from: new Address((string) config('mail.from.address'), $this->order->store_name),
            replyTo: filter_var($customer, FILTER_VALIDATE_EMAIL) ? [new Address($customer, (string) $this->order->customer_name)] : [],
            subject: 'New paid order '.$this->order->order_number.' — '.order_price($this->order, $this->order->grand_total),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-new-order');
    }

    public function attachments(): array
    {
        return [];
    }
}
