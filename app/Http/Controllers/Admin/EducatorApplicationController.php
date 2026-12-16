<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EducatorApplicationApproved;
use App\Mail\EducatorApplicationRejected;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EducatorApplicationController extends Controller
{
    public function index(Request $request): View
    {
        \Illuminate\Support\Facades\Gate::authorize('viewAny', EducatorApplication::class);

        $status = $request->query('status', 'all');

        $applications = EducatorApplication::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => EducatorApplication::count(),
            'pending' => EducatorApplication::where('status', 'pending')->count(),
            'approved' => EducatorApplication::where('status', 'approved')->count(),
            'rejected' => EducatorApplication::where('status', 'rejected')->count(),
        ];

        return view('admin.educator-applications.index', compact('applications', 'counts', 'status'));
    }

    public function show(EducatorApplication $application): View
    {
        \Illuminate\Support\Facades\Gate::authorize('view', $application);

        return view('admin.educator-applications.show', compact('application'));
    }

    public function approve(EducatorApplication $application): RedirectResponse
    {
        \Illuminate\Support\Facades\Gate::authorize('approve', $application);

        if (! $application->isPending()) {
            return back()->with('status', 'Only pending applications can be approved.');
        }

        // Generated inside the transaction, emailed once, never stored or logged.
        $temporaryPassword = null;
        $usedExistingPassword = false;

        DB::transaction(function () use ($application, &$temporaryPassword, &$usedExistingPassword) {
            // Reuse the existing User system: link by email or create the account.
            $user = User::where('email', $application->email)->first();

            if (! $user) {
                $temporaryPassword = Str::password(16, symbols: false);

                $user = User::create([
                    'name' => $application->name,
                    'email' => $application->email,
                    'password' => Hash::make($temporaryPassword),
                    'role' => 'creator',
                    'must_change_password' => true,
                ]);
            } else {
                // Never overwrite a password the educator already controls.
                // They may have registered as a student before applying and
                // their existing credentials must keep working.
                $usedExistingPassword = ! empty($user->password);

                $updates = ['role' => 'creator'];

                // Defensive: a legacy row without a password still gets secure
                // access instead of being emailed a password that does not work.
                if (empty($user->password)) {
                    $temporaryPassword = Str::password(16, symbols: false);
                    $updates['password'] = Hash::make($temporaryPassword);
                    $updates['must_change_password'] = true;
                }

                $user->forceFill($updates)->save();
            }

            Creators::firstOrCreate(
                ['email' => $application->email],
                ['user_id' => $user->id, 'name' => $application->name, 'phone' => $application->phone]
            );

            // Keep the creator profile linked to the canonical account even if
            // a legacy row was created before the user existed.
            Creators::where('email', $application->email)
                ->whereNull('user_id')
                ->update(['user_id' => $user->id]);

            $application->forceFill([
                'status' => EducatorApplication::STATUS_APPROVED,
                'user_id' => $user->id,
                'decided_at' => now(),
            ])->save();
        });

        $application->refresh();

        // Educators must confirm their address too. This is a critical email,
        // so it is delivered immediately rather than waiting for the queue
        // cron. Failures are caught and logged inside User.
        if ($application->user && ! $application->user->hasVerifiedEmail()) {
            $application->user->sendEmailVerificationNotification();
        }

        // Queued (ShouldQueue mailable): approval must not 500 if SMTP is slow/down.
        try {
            Mail::to($application->email)->queue(
                (new EducatorApplicationApproved($application, $temporaryPassword, $usedExistingPassword))->afterCommit()
            );
        } catch (\Throwable $e) {
            report($e);
        }

        $message = $usedExistingPassword
            ? 'Application approved. The educator was emailed their login details; their existing password was left unchanged.'
            : 'Application approved. Temporary credentials were emailed to the educator.';

        return redirect()
            ->route('admin.educator-applications.show', $application)
            ->with('status', $message);
    }

    public function reject(Request $request, EducatorApplication $application): RedirectResponse
    {
        \Illuminate\Support\Facades\Gate::authorize('reject', $application);

        $request->validate(['admin_note' => 'nullable|string|max:2000']);

        if (! $application->isPending()) {
            return back()->with('status', 'Only pending applications can be rejected.');
        }

        $application->forceFill([
            'status' => EducatorApplication::STATUS_REJECTED,
            'admin_note' => $request->input('admin_note'),
            'decided_at' => now(),
        ])->save();

        // Queued: rejection must not 500 if SMTP is slow/down.
        try {
            Mail::to($application->email)->queue((new EducatorApplicationRejected($application))->afterCommit());
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('admin.educator-applications.show', $application)
            ->with('status', 'Application rejected. The applicant was notified by email.');
    }
}
