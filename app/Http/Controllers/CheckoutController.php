<?php
namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\OrderShop;
//use App\Services\StripeService;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

class CheckoutController extends Controller {

    public function createSession(CheckoutRequest $request)
    {
        $data = $request->validated();
        $user = $request->user(); // Беремо поточного авторизованого користувача
        Log::info($request->items);// null
        Log::info('Початок створення сесії Stripe', [
            'user_id' => $user?->id,
            'email'   => $data['email'],
            'amount'  => $data['amount'],
            'time'    => now()->toDateTimeString(),
        ]);
        try {
            $order = OrderShop::create([
                'user_id' => $user->id,
                'email' => $data['email'],
                'total' => $data['amount'],
                'status' => 'pending',
            ]);

            // Готуємо масив для attach() у форматі: [product_id => ['quantity' => ..., 'price' => ...]]
            $attachData = [];
            foreach ($request->items as $item) {
                // Бажано брати актуальну ціну з БД, щоб покупець не міг підмінити ціну на фронтенді
                $product = Product::findOrFail($item['id']);

                $attachData[$product->id] = [
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                ];
            }
            // 3. Одним SQL-запитом зберігаємо всі товари замовлення у таблицю order_shop_product
            $order->products()->attach($attachData);

            $amountToPay = $data['amount'];
            $amountInCents = (int) round($amountToPay * 100);


            Stripe::setApiKey(env('STRIPE_SECRET'));
            $session = StripeSession::create([
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Оплата за товар: ',
                            'description' => 'Товар сплачений для ' . $data['email'],
                        ],
                        'unit_amount' =>  $amountInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'client_reference_id' => (string) $order->id,
                'success_url' => 'http://localhost/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => 'http://localhost/cancel',
            ]);
            Log::info('Сесію Stripe успішно створено', [
                'order_id'   => $order->id,
                'session_id' => $session->id,
            ]);
            return response()->json(['url' => $session->url]);
        } catch (\Exception $e) {
            Log::error('Помилка при створенні сесії Stripe', [
                'user_id' => $user?->id,
                'error'   => $e->getMessage(),
            ]);
            return response()->json(['error' => $e->getMessage()], 422); // Код ошибки валидации/биллинга
        }
    }

    public function getSessionStatus($sessionId)
    {
        Log::info('getSessionStatus');
        try {
            // Инициализируем Stripe с вашим секретным ключом
            Stripe::setApiKey(config('services.stripe.secret'));

            // Запрашиваем состояние сессии напрямую у Stripe API
            $session = StripeSession::retrieve($sessionId);

            $amount = (int) round($session->amount_total / 100);
            // Возвращаем JSON-ответ для вашего Vue-компонента
            return response()->json([
                'id' => $sessionId,
                'status' => $session->status, // 'open', 'complete', 'expired'
                'payment_status' => $session->payment_status, // 'paid', 'unpaid'
                'customer_email' => $session->customer_details->email ?? null,
                'amount' => $amount,
                'order_id' => $session->client_reference_id
            ]);

        } catch (\Exception $e) {
            Log::error('Помилка при отриманні статуса платежа', [
                'sessionId' => $sessionId,
                'error'   => $e->getMessage(),
            ]);
            return response()->json([
                'error' => 'Не удалось получить статус платежа: ' . $e->getMessage()
            ], 500);
        }
    }

}
