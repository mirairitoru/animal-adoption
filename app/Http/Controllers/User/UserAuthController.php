<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserAuthController extends Controller
{
    use ThrottlesLogins;

    public function login(Request $request)
    {
        $request->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required'],
            ],
            [
                'email.required' => 'メールアドレスを入力してください',
                'email.email' => 'メールアドレス形式で入力してください',
                'password.required' => 'パスワードを入力してください',
            ]
        );
        
        $this->ensureIsNotRateLimited($request, 'web');

        if (Auth::guard('web')->attempt([
            'email' => $request->email,
            'password' => $request->password,
        ])) {
            $this->clearLoginAttempts($request, 'web');
            $request->session()->regenerate();
            return redirect()->intended(route('animals'));
        }
        $this->hitLoginAttempt($request, 'web');

        return back()->withErrors([
            'email' => 'メールアドレスまたはパスワードが正しくありません',
            ])->withInput($request->only('email'))->with('login_type', 'user');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        // セッションの中身を破棄し、CSRFトークンを作り直す
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

