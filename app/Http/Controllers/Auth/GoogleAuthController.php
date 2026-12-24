<?php

namespace App\Http\Controllers\Auth;

use App\Models\Creators;
use App\Models\User;
use App\Services\CresciasNotifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Fortify;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController
{
    public function redirect(Request $request): RedirectResponse
    {
        $intent = $request->query('intent') === 'register' ? 'register' : 'login';
        $checkoutIntent = $request->session()->get('checkout_after_auth');
        if (is_string($checkoutIntent) && str_starts_with($checkoutIntent, '/checkout/')) {
            $request->session()->put('checkout_after_auth', $checkoutIntent);
        } else {
            $request->session()->forget('checkout_after_auth');
        }

        if (! $this->hasGoogleConfiguration()) {
            return redirect()->route($intent)->withErrors([
                'email' => 'Google sign-in is temporarily unavailable. Please use your email and password.',
            ]);
        }

        $request->session()->put('google_auth_intent', $intent);

        try {
            return Socialite::driver('google')->redirect();
        } catch (\Exception $exception) {
            Log::warning('Google sign-in could not be started.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route($intent)->withErrors([
                'email' => 'Google sign-in is temporarily unavailable. Please try again or use your email and password.',
            ]);
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull('google_auth_intent', 'login');
        $fallbackRoute = $intent === 'register' ? 'register' : 'login';

        if ($request->filled('error')) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Google sign-in was cancelled. You can try again or use your email and password.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            Log::notice('Google sign-in callback had an invalid OAuth state.');

            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Google sign-in could not be verified. Please try again.',
            ]);
        } catch (\Exception $exception) {
            Log::warning('Google sign-in could not be completed.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Google sign-in could not be completed. Please try again or use your email and password.',
            ]);
        }

        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $rawUser = $googleUser->getRaw();

        if (
            $googleId === ''
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($rawUser['email_verified'] ?? null) !== true
        ) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Google did not provide a valid, verified email address. Please use your email and password.',
            ]);
        }

        $name = trim((string) $googleUser->getName());
        $name = $name !== '' ? $name : Str::before($email, '@');

        try {
            $result = DB::transaction(function () use ($googleId, $email, $name): array {
                $user = User::query()
                    ->where('google_id', $googleId)
                    ->lockForUpdate()
                    ->first();

                if ($user) {
                    if ($user->isSuspended() || ! $this->isStudentAccount($user)) {
                        return ['error' => 'This account cannot sign in with Google. Please contact support or use the correct account sign-in page.'];
                    }

                    return ['user' => $user, 'created' => false];
                }

                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($user) {
                    if ($user->isSuspended() || ! $this->isStudentAccount($user)) {
                        return ['error' => 'This account cannot sign in with Google. Please contact support or use the correct account sign-in page.'];
                    }

                    if ($user->google_id !== null && $user->google_id !== $googleId) {
                        return ['error' => 'This email is already linked to a different Google account. Please use your existing sign-in method.'];
                    }

                    $user->forceFill([
                        'google_id' => $googleId,
                        'email_verified_at' => $user->email_verified_at ?? now(),
                    ])->save();

                    return ['user' => $user, 'created' => false];
                }

                $alreadyCreator = Creators::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->exists();

                if ($alreadyCreator) {
                    return ['error' => 'This account cannot sign in with Google. Please contact support or use the correct account sign-in page.'];
                }

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::random(64),
                    'role' => 'user',
                    'google_id' => $googleId,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                return ['user' => $user, 'created' => true];
            });
        } catch (QueryException $exception) {
            Log::warning('Google sign-in encountered an account uniqueness conflict.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'This Google account could not be linked. Please use your email and password or contact support.',
            ]);
        }

        if (isset($result['error'])) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => $result['error'],
            ]);
        }

        /** @var User $user */
        $user = $result['user'];

        if (
            $user->two_factor_secret
            && (! Fortify::confirmsTwoFactorAuthentication() || $user->two_factor_confirmed_at)
        ) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => false,
            ]);

            TwoFactorAuthenticationChallenged::dispatch($user);

            return redirect()->route('two-factor.login');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $checkoutIntent = $request->session()->pull('checkout_after_auth');

        if ($result['created']) {
            CresciasNotifier::welcome($user);
        }

        if (is_string($checkoutIntent)
            && str_starts_with($checkoutIntent, '/checkout/')
            && parse_url($checkoutIntent, PHP_URL_HOST) === null
        ) {
            return redirect()->to($checkoutIntent);
        }

        return redirect()->route('dashboard');
    }

    private function hasGoogleConfiguration(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function isStudentAccount(User $user): bool
    {
        if ($user->role !== 'user') {
            return false;
        }

        return ! Creators::query()
            ->where('user_id', $user->getKey())
            ->orWhereRaw('LOWER(email) = ?', [Str::lower($user->email)])
            ->exists();
    }
}
