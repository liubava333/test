<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller {

    public function index(Request $request, ProductService $productService)
    {
        $filters = $request->only(['category', 'price_from', 'price_to', 'search']);
        return response()->json($productService->getFilteredProducts($filters));
    }

    public function show(Product $product)
    {
        return response()->json($product);
    }
}
