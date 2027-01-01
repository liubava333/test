<?php

namespace App\Policies;

use App\Models\Image;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ImagePolicy
{
    public function __construct(
        private readonly Request $request) 
    {}
    
    public function update(?User $user, Image $image): Response
    {
        return $this->isOwner($user, $image)
            ? Response::allow()
            : Response::deny('Ви можете редагувати лише власні завантажені фото.');
    }

    public function delete(?User $user, Image $image): Response
    {
        return $this->isOwner($user, $image)
            ? Response::allow()
            : Response::deny('Ви можете видаляти лише власні завантажені фото.');
    }

    /**
     * Спільна перевірка: чи належить фото авторизованому юзеру або гостю
     */
    private function isOwner(?User $user, Image $image): bool
    {
        // 1. Якщо користувач залогінений — звіряємо user_id
        if ($user) {
            return $user->id === $image->user_id;
        }

        // 2. Якщо це гість — звіряємо guest_token із заголовка запиту
        $guestToken = $this->request->header('X-Guest-Token');
        return !empty($guestToken) && $image->guest_token === $guestToken;
    }
}
