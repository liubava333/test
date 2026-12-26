<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImagePolicyTest extends TestCase
{
    use RefreshDatabase; // Очищає тестову БД після кожного тесту

    public function test_user_can_delete_own_image(): void
    {
        Storage::fake('public'); // Підміняємо реальний диск на віртуальний
        $author = User::factory()->create();

        $image = Image::create([
            'user_id' => $author->id,
            'path'    => 'uploads/test.webp',
        ]);

        // Імітуємо вхід за Sanctum-токеном від імені автора
        Sanctum::actingAs($author);

        $response = $this->deleteJson("/api/images/{$image->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
    }

    public function test_user_cannot_delete_someone_elses_image(): void
    {
        $author = User::factory()->create();
        $stranger = User::factory()->create();

        $image = Image::create([
            'user_id' => $author->id,
            'path'    => 'uploads/secret.webp',
        ]);

        // Заходимо під іншим користувачем
        Sanctum::actingAs($stranger);

        $response = $this->deleteJson("/api/images/{$image->id}");

        // Перевіряємо, що спрацювала ImagePolicy і повернула 403
        $response->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Ви можете видаляти лише власні завантажені фото.',
            ]);

        $this->assertDatabaseHas('images', ['id' => $image->id]);
    }
}
