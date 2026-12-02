<?php
namespace App\Events;

use App\Models\OrderShop;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPaid {
    use Dispatchable, SerializesModels;

    public function __construct(public OrderShop $order) {}
}
