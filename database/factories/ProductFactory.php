<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['Електроніка', 'Одяг', 'Книги', 'Взуття'];

        $adjectives = ['Сучасний', 'Стильний', 'Потужний', 'Зручний', 'Класичний', 'Професійний', 'Легкий'];
        $nouns = ['Смартфон', 'Ноутбук', 'Рюкзак', 'Годинник', 'Світильник', 'Навушники', 'Кросівки', 'Планшет', 'Гаманець'];

        // Генеруємо реалістичну назву, наприклад: "Сучасний Смартфон Pro"
        $productName = $this->faker->randomElement($adjectives)
            . ' ' . $this->faker->randomElement($nouns)
            . ' ' . $this->faker->bothify('??-###');

        return [
            'name'     => $productName,
            'category' => $this->faker->randomElement($categories),
            'price'    => $this->faker->randomFloat(2, 100, 15000),
            'quantity' => $this->faker->numberBetween(0, 50),
        ];
    }
}
