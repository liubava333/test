<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    public function index(Request $request) {
        $query = Order::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->input('sort_by', 'id');
        $sortOrder = in_array(strtolower($request->input('sort_order')), ['asc', 'desc'])
            ? $request->input('sort_order')
            : 'desc';

        // Валидация полей для защиты от SQL-инъекций
        $allowedSorts = ['id', 'customer_name', 'status', 'total_amount'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $users = $query->paginate(10);
        return response()->json($users);
    }
}
