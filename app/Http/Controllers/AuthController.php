<?php

namespace App\Http\Controllers;

use App\Contracts\AuthServiceInterface;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    protected AuthServiceInterface $authService;

    // Внедряем сервис через конструктор
    public function __construct(AuthServiceInterface $authService)
    {
        $this->authService = $authService;
    }
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|min:4|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
        ]);

        // Вызываем метод сервиса
        $user = $this->authService->register($validated);

        // Автоматически генерируем токен после регистрации
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'auth_token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);
        $token = $this->authService->login($credentials);

        if (!$token) {
            return response()->json(['message' => 'Неверный email или пароль'], 401);
        }
        $user = User::where('email', $credentials['email'])->firstOrFail();

        return response()->json([
            'user' => $user,
            'auth_token' => $token,
//            'token_type' => 'Bearer',
        ]);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();
        return response()->json(['message' => 'Успішно видалено']);
    }
}
