<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class WebAuthService
{
    public function register(array $data): User
    {
        $data['user_type'] = UserType::USER->value;

        return User::create($data);
    }

    public function attemptLogin(array $credentials): bool
    {
        return Auth::attempt($credentials);
    }

    public function logout(): void
    {
        Auth::logout();
    }
}
