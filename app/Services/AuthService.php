<?php


namespace App\Services;

use App\Contracts\AuthServiceInterface;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthService implements AuthServiceInterface
{
    // Логика регистрации и вставки в БД
    public function register(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']), // Обязательно хешируем пароль
        ]);
    }

    // Логика авторизации
    public function login(array $credentials): ?string
    {
        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return null; // Неверные данные
        }

        // Генерируем Sanctum API токен
        return $user->createToken('auth_token')->plainTextToken;
    }

    public function logout(): void {
//        $request->user()->currentAccessToken()->delete();
        Log::info(auth()->user());
        auth()->user()->currentAccessToken()->delete();
    }
}
