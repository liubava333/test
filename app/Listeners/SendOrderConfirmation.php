<?php
namespace App\Listeners;

use App\Events\OrderPaid;
use App\Mail\OrderPaidInvoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmation implements ShouldQueue {
    public function handle(OrderPaid $event) {
        // Логика отправки Email клиенту через очередь
        Mail::to($event->order->email)->send(new OrderPaidInvoice($event->order));
    }
}
