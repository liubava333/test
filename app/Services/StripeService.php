<?php
//namespace App\Services;
//
//use Stripe\StripeClient;
//
//class StripeService {
//    protected $stripe;
//
//    public function __construct() {
//        $this->stripe = new StripeClient(config('services.stripe.secret'));
//    }
//
//    public function createCharge(int $amount, string $token, string $email) {
//        return $this->stripe->charges->create([
//            'amount' => $amount * 100, // Переводим в копейки/центы
//            'currency' => 'usd',
//            'source' => $token,
//            'description' => "Order by $email",
//        ]);
//    }
//}
