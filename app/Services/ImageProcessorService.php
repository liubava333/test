<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Imagick\Driver;

class ImageProcessorService
{
    private ImageManager $manager;

    public function __construct()
    {
        // Ініціалізуємо менеджер із драйвером ImageMagick
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Обробляє фото (зміна розміру, обрізка, стиснення, WebP) і зберігає на диск.
     */
    public function processAndSave(UploadedFile $file, array $options = []): string
    {
        // 1. Читаємо завантажений файл
        $image = $this->manager->read($file->getPathname());

        // 2. Обрізка або зміна розміру
        if (!empty($options['crop_width']) && !empty($options['crop_height'])) {
            // Розумна обрізка з центру до точних розмірів (наприклад, 500x500 для квадратної картки)
            $image->cover((int) $options['crop_width'], (int) $options['crop_height']);
        } elseif (!empty($options['max_width'])) {
            // Пропорційне зменшення ширини, якщо фото занадто велике (без розтягування малих)
            $image->scaleDown(width: (int) $options['max_width']);
        }

        // 3. Якість стиснення (за замовчуванням 80% — оптимальний баланс ваги і якості)
        $quality = (int) ($options['quality'] ?? 80);

        // 4. Конвертація у WebP (або збереження в оригінальному форматі)
        $convertToWebp = $options['to_webp'] ?? true;

        if ($convertToWebp) {
            $encoded = $image->toWebp($quality);
            $extension = 'webp';
        } else {
            $encoded = $image->encodeByMediaType(quality: $quality);
            $extension = $file->extension();
        }

        // 5. Зберігаємо готовий файл у storage/app/public/uploads
        $path = 'uploads/' . Str::uuid() . '.' . $extension;
        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }
}
