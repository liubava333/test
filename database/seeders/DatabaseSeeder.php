<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
         User::factory(10)->create();

//        User::factory()->create([
//            'name' => 'Test User',
//            'email' => 'test@example.com',
//        ]);

        // Запускаем фабрику и создаем 5000 случайных заказов в БД
        Order::factory()->count(5000)->create();


        // Налаштування для кожної категорії: запит до API + відповідні слова для назв
        $categoriesConfig = [
            'Електроніка' => [
                'api_category' => 'laptops',
                'nouns'        => ['Ноутбук', 'Ультрабук', 'Макбук', 'Ігровий ноутбук'],
            ],
            'Одяг' => [
                'api_category' => 'mens-shirts',
                'nouns'        => ['Сорочка', 'Футболка', 'Поло', 'Теніска'],
            ],
            'Взуття' => [
                'api_category' => 'mens-shoes',
                'nouns'        => ['Кросівки', 'Кеди', 'Туфлі', 'Черевики'],
            ],
            'Аксесуари' => [ // Замість 'Книги', щоб відповідало фото з DummyJSON
                'api_category' => 'mobile-accessories',
                'nouns'        => ['Навушники', 'Повербанк', 'Чохол', 'Зарядний пристрій'],
            ],
        ];

        $adjectives = ['Сучасний', 'Стильний', 'Якісний', 'Зручний', 'Класичний', 'Новий'];

        foreach ($categoriesConfig as $ukrCategory => $config) {
            $response = Http::get("https://dummyjson.com/products/category/{$config['api_category']}");
            $items = $response->json('products') ?? [];

            for ($i = 0; $i < 25; $i++) {
                // Використовуємо правильний синтаксис з /seed/ на випадок, якщо API не відповість
                $photo = !empty($items)
                    ? $items[$i % count($items)]['thumbnail']
                    : "https://picsum.photos{$config['api_category']}-{$i}/400/400";

                // Формуємо назву, яка точно відповідає категорії та фото
                $name = fake()->randomElement($adjectives)
                    . ' ' . fake()->randomElement($config['nouns'])
                    . ' ' . fake()->bothify('??-###');

//                Product::factory()->create([
//                    'name'     => $name,
//                    'category' => $ukrCategory,
//                    'image'    => $photo,
//                ]);
            }
        }
    }
}
