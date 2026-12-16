<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Small helper for keeping students, educators and administrators on their
 * own login / password-reset / dashboard flow. All three roles share Laravel's
 * single `web` guard, so the account context must be carried explicitly.
 */
class AccountContext
{
    public const STUDENT = 'student';
    public const CREATOR = 'creator';
    public const ADMIN = 'admin';

    public static function forUser(?User $user): string
    {
        if (! $user) {
            return self::STUDENT;
        }

        if ($user->isAdmin()) {
            return self::ADMIN;
        }

        if ($user->isCreator()) {
            return self::CREATOR;
        }

        return self::STUDENT;
    }

    public static function fromRequest(?Request $request = null): string
    {
        $request ??= request();

        $account = strtolower((string) $request->input(
            'account',
            $request->query('account', '')
        ));

        if (in_array($account, [self::STUDENT, self::CREATOR, self::ADMIN], true)) {
            return $account;
        }

        return self::forUser($request->user());
    }

    public static function loginRoute(string $account = self::STUDENT): string
    {
        return match ($account) {
            self::CREATOR => 'creator.login',
            self::ADMIN => 'admin.login',
            default => 'login',
        };
    }

    public static function dashboardRoute(string $account = self::STUDENT): string
    {
        return match ($account) {
            self::CREATOR => 'creator.dashboard',
            self::ADMIN => 'admin.dashboard',
            default => 'dashboard',
        };
    }

    public static function label(string $account = self::STUDENT): string
    {
        return match ($account) {
            self::CREATOR => 'Educator',
            self::ADMIN => 'Administrator',
            default => 'Student',
        };
    }

    /**
     * Route parameters for account-aware auth links. Student links stay clean.
     *
     * @return array<string, string>
     */
    public static function params(string $account = self::STUDENT): array
    {
        return $account === self::STUDENT ? [] : ['account' => $account];
    }
}
