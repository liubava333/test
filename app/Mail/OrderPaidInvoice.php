<?php

namespace App\Mail;

use App\Models\OrderShop;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPaidInvoice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OrderShop $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Оплата замовлення #' . $this->order->id . ' підтверджена',
        );
    }

    public function content(): Content
    {
        // Відправляємо чистий HTML без використання Blade-файлів
        return new Content(
            htmlString: "
                <h1>Дякуємо за замовлення!</h1>
                <p>Ваше замовлення <strong>#{$this->order->id}</strong> на суму <strong>\${$this->order->total}</strong> успішно оплачено.</p>
            ",
        );
    }
}
