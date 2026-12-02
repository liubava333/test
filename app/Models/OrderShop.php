<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OrderShop extends Model
{
    protected $table = 'order_shops';

    protected $fillable = [
        'email',
        'total',
        'status',
        'stripe_session_id',
        'user_id',
    ];

    public function products(): BelongsToMany // це зв'язок «багато-до-багатьох» (Many-to-Many)
    { // одне замовлення (OrderShop) може містити багато різних товарів (Product)
        return $this->belongsToMany(Product::class, 'order_shop_product')
            ->withPivot('quantity', 'price')
            ->withTimestamps();
    }
}
