<?php
namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductService {
    public function getFilteredProducts(array $filters) {

        return Product::query()
            ->when(!empty($filters['search']), function (Builder $query) use ($filters) {
                // Шукаємо входження слова в назву товару (регістронезалежно в MySQL)
                $query->where('name', 'LIKE', '%' . trim($filters['search']) . '%');
            })
            ->when(isset($filters['category']), function (Builder $query) use ($filters) {
                $query->where('category', $filters['category']);
            })
            ->when(isset($filters['price_from']), function (Builder $query) use ($filters) {
                $query->where('price', '>=', $filters['price_from']);
            })
            ->when(isset($filters['price_to']), function (Builder $query) use ($filters) {
                $query->where('price', '<=', $filters['price_to']);
            })
            ->paginate(6);
    }
}
