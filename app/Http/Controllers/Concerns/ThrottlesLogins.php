<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ログインの総当たり対策（ユーザー・保護団体共通）
 *
 * - 同じメールアドレス＋IP からの失敗は 5 回まで
 * - 同じメールアドレスへの失敗は IP を問わず 20 回まで
 *   （X-Forwarded-For を偽装して IP を変えても無制限にはならないようにする）
 * どちらも 60 秒で解除される。
 */
trait ThrottlesLogins
{
    protected int $maxAttemptsPerIp = 5;

    protected int $maxAttemptsPerEmail = 20;

    protected int $lockoutSeconds = 60;

    /**
     * @throws ValidationException
     */
    protected function ensureIsNotRateLimited(Request $request, string $guard): void
    {
        foreach ($this->throttleLimits($request, $guard) as $key => $max) {
            if (! RateLimiter::tooManyAttempts($key, $max)) {
                continue;
            }

            event(new Lockout($request));

            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "ログインの試行回数が多すぎます。{$seconds}秒後にもう一度お試しください。",
            ])->status(429);
        }
    }

    protected function hitLoginAttempt(Request $request, string $guard): void
    {
        foreach (array_keys($this->throttleLimits($request, $guard)) as $key) {
            RateLimiter::hit($key, $this->lockoutSeconds);
        }
    }

    protected function clearLoginAttempts(Request $request, string $guard): void
    {
        // メール＋IP の失敗回数だけ消す（メール単位の回数は他の IP からの攻撃分を含むため残す）
        RateLimiter::clear($this->throttleKeyForIp($request, $guard));
    }

    /**
     * @return array<string, int>
     */
    private function throttleLimits(Request $request, string $guard): array
    {
        return [
            $this->throttleKeyForIp($request, $guard) => $this->maxAttemptsPerIp,
            $this->throttleKeyForEmail($request, $guard) => $this->maxAttemptsPerEmail,
        ];
    }

    private function throttleKeyForIp(Request $request, string $guard): string
    {
        return $this->throttleKeyForEmail($request, $guard).'|'.$request->ip();
    }

    private function throttleKeyForEmail(Request $request, string $guard): string
    {
        return 'login:'.$guard.':'.Str::transliterate(Str::lower((string) $request->input('email')));
    }
}
