<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Http\Request;

interface AuthServiceInterface
{
    public function register(array $data): User;

    public function login(array $credentials): ?string; // Возвращает токен или null

    public function logout(): void;
}
