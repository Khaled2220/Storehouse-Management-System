<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;

class WebAuthService
{
    public function register(array $data): User
    {
        $data['user_type'] = UserType::USER->value;

        return User::create($data);
    }

    public function attemptLogin(array $credentials): RedirectResponse
    {
        if (! Auth::attempt($credentials)) {
        return redirect()
            ->route('login')
            ->withErrors(['email' => 'Invalid email or password'])
            ->onlyInput('email');
        }

        request()->session()->regenerate();

        return redirect()->route('products.index');
    }

    public function logout(): void
    {
        Auth::logout();

        request()->session()->invalidate();

        request()->session()->regenerateToken();
    }
}
