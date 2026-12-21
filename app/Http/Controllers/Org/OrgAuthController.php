<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrgAuthController extends Controller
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
                'password' => 'パスワードを入力してください',
            ]
        );

        $this->ensureIsNotRateLimited($request, 'org');

        if (Auth::guard('org')->attempt([
            'email' => $request->email,
            'password' => $request->password,
        ])) {

            $this->clearLoginAttempts($request, 'org');
            $request->session()->regenerate();

            return redirect()->route('animals');
        }

        $this->hitLoginAttempt($request, 'org');

        return back()->withErrors([
            'email' => 'メールアドレスまたはパスワードが正しくありません'
            ])->withInput($request->only('email'))->with('login_type', 'org');
    }

    public function logout(Request $request)
    {
        Auth::guard('org')->logout();

        // セッションの中身を破棄し、CSRFトークンを作り直す
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
