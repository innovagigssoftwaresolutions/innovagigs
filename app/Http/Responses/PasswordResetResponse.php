<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\AccountContext;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;

/**
 * Send each account type back to its own sign-in flow after a password reset.
 * Fortify's default always redirects to /login, which stranded educators and
 * administrators on the learner login page.
 */
class PasswordResetResponse implements PasswordResetResponseContract
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => trans($this->status)], 200);
        }

        // Fortify does not log the user in after a reset, so resolve the
        // account type from the submitted email first, then fall back to the
        // account context carried by the form.
        $account = AccountContext::fromRequest($request);

        if (! $request->user() && $request->filled('email')) {
            $user = User::where('email', $request->input('email'))->first();

            if ($user) {
                $account = AccountContext::forUser($user);
            }
        } elseif ($request->user()) {
            $account = AccountContext::forUser($request->user());
        }

        return redirect()
            ->route(AccountContext::loginRoute($account))
            ->with('status', trans($this->status));
    }
}
