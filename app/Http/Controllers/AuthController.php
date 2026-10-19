<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login'); // файл resources/views/auth/login.blade.php
    }

    public function login(Request $request)
    {
        // validate: проверяет поля. При ошибке сам вернёт назад с $errors и старыми значениями
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // attempt: ищет пользователя по email и сверяет хеш пароля
        if (Auth::attempt($credentials)) {
            $request->session()->regenerate(); // новая сессия: защита от кражи сессии
            return redirect()->intended(route('home')); // туда, куда шёл до логина, либо на главную
        }

        return back()
            ->withErrors(['email' => 'Неверный email или пароль'])
            ->onlyInput('email'); // email остаётся в форме
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',   // unique: нет такого email в таблице users
            'password' => 'required|string|min:6|confirmed',  // confirmed: совпадает с полем password_confirmation
        ]);

        // Роль НЕ берём из формы: иначе любой отправит role=admin
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // хешируется автоматически (cast 'hashed' в User)
            'role' => 'client',
        ]);

        Auth::login($user); // сразу входим
        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();       // уничтожить сессию
        $request->session()->regenerateToken();  // новый CSRF-токен

        return redirect()->route('home');
    }
}