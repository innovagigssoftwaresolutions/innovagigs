<?php

namespace App\Http\Responses;

use App\Support\AccountContext;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

/**
 * Send each account type back to its own workspace after email verification.
 * Fortify's default always redirects to the learner dashboard.
 */
class VerifyEmailResponse implements VerifyEmailResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        $account = $request->user()
            ? AccountContext::forUser($request->user())
            : AccountContext::fromRequest($request);

        return redirect()->intended(
            route(AccountContext::dashboardRoute($account), absolute: false).'?verified=1'
        );
    }
}
