<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImageRequest;
use App\Models\Image;
use App\Services\ImageProcessorService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function index()
    {
        $images = Image::select(['id', 'user_id', 'path', 'guest_token'])
            ->latest()
            ->get();
        return response()->json([
            'images' => $images
        ], 200);
    }

    public function upload(ImageRequest $request, ImageProcessorService $processor) {
//        $user = $request->user('sanctum');
        $userId = auth('sanctum')->id();
        $guestToken = $request->header('X-Guest-Token');

        // Захист: якщо ні токена юзера, ні гостьового токена немає
        if (!$userId && !$guestToken) {
            return response()->json(['message' => 'Не вдалося ідентифікувати користувача'], 400);
        }

        // Параметри обробки (можна брати з $request або задати жорстко)
        $options = [
            'to_webp'     => $request->boolean('to_webp', true),
            'quality'     => $request->input('quality', 80),
            'max_width'   => $request->input('max_width'),
            'crop_width'  => $request->input('crop_width'),
            'crop_height' => $request->input('crop_height'),
        ];
        $savedImages = [];
        foreach ($request->file('images') as $file) {
            $path = $processor->processAndSave($file, $options);

            // обовязково створити sim-link: sail artisan storage:link
            $imageModel = Image::create([
                'user_id' => $userId,
                'guest_token' => $userId ? null : $guestToken,
                'path' => $path
            ]);
            $savedImages[] = [
                'id' => $imageModel->id,
                'user_id' => $userId,
                'guest_token' => $userId ? null : $guestToken,
                'url' => $imageModel->url
            ];
        }
        return response()->json(['images' => $savedImages], 201);
    }

    public function destroy($id) {
        $image = Image::findOrFail($id);
        Gate::forUser(auth('sanctum')->user())->authorize('delete', $image);
//        Gate::authorize('delete', $image);
        // Удаляем физический файл из хранилища storage
        Storage::disk('public')->delete($image->path);

        $image->delete();

        return response()->json(['message' => 'Успешно удалено'], 200);
    }

    public function update(ImageRequest $request, $id) {
        Log::info('controller update');
        $image = Image::findOrFail($id);
        Gate::forUser(auth('sanctum')->user())->authorize('update', $image);

//        Gate::authorize('update', $image);
        // Удаляем старый файл
        Storage::disk('public')->delete($image->path);

        // Сохраняем новый
        $newPath = $request->file('image')->store('uploads', 'public');

        $image->update([
            'path' => $newPath,
        ]);

        return response()->json(['url' => $image->url], 200);
    }
}
