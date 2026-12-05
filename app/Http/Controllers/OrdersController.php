<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


class OrdersController extends Controller
{

    public function index(Request $request) {
        $query = Order::query();

        // 1. Поиск / Фильтрация
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");
            });
        }

        // 2. Сортировка (по умолчанию id, desc)
        $sortBy = $request->input('sort_by', 'id');
        $sortOrder = $request->input('sort_order', 'desc');

        // Валидация полей для защиты от SQL-инъекций
        $allowedSorts = ['id', 'customer_name', 'status', 'total_amount'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // 3. Пагинация
        $users = $query->paginate(10);
        Log::info($users);
        return response()->json($users);
    }

}
