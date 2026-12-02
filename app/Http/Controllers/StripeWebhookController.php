<?php
namespace App\Http\Controllers;

use App\Events\OrderPaid;
use App\Models\OrderShop;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    public function handleWebhook(Request $request)
    {
        Log::info('WEBHOOK start');

        $payload = $request->getContent(); // payload = полезний груз/нагрузка
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = env('STRIPE_WEBHOOK_SECRET');

        try {
            // Верификация, что запрос пришел именно от Stripe, а не от мошенников
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
            Log::info($event);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // Обрабатываем только успешные платежи
        if ($event->type === 'checkout.session.completed') {
            Log::info('платіж успішний');
            $session = $event->data->object;

            if ($session->payment_status === 'paid') {
                // Завантажуємо замовлення разом із купленими товарами
                $order = OrderShop::with('products')->find($session->client_reference_id);

                if ($order && $order->status !== 'paid') {
                    Log::info('orderStatus is paid');
                    DB::transaction(function () use ($order, $session) {
                        // 1. Оновлюємо статус замовлення
                        $order->update([
                            'status' => 'paid',
                            'stripe_session_id' => $session->id,
                        ]);
                        Log::info('Статус замовлення оновлено');

                        foreach ($order->products as $product) {
                            $purchasedQty = $product->pivot->quantity;

                            Product::where('id', $product->id)
                                ->where('quantity', '>=', $purchasedQty)
                                ->decrement('quantity', $purchasedQty);
                        }
                    });

                    // 3. Відправляємо подію (відправка чека/листа тощо) після успішної транзакції
                    event(new OrderPaid($order));
                }
            }

            $orderId = $session->client_reference_id ?? null;
            $amountPaid = $session->amount / 100;  // Переводим обратно в гривны/доллары

            if ($orderId !== null) {

                Log::info("Вебхук Stripe: Заказ {$orderId} успешно створено на суму {$amountPaid}.");


            } else {
                Log::error("Заказ с ID  не найден в базе данных при обработке вебхука.");
            }
        }
        // Stripe требует всегда возвращать 200 OK, иначе он будет присылать это уведомление повторно
        return response()->json(['status' => 'success'], 200);
        }
}
