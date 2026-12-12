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
        $temporaryPassword = Str::random(12);

        DB::transaction(function () use ($application, $temporaryPassword) {
            // Reuse the existing User system: link by email or create the account.
            $user = User::where('email', $application->email)->first();

            if (! $user) {
                $user = User::create([
                    'name' => $application->name,
                    'email' => $application->email,
                    'password' => Hash::make($temporaryPassword),
                    'role' => 'creator',
                    'must_change_password' => true,
                ]);
            } else {
                $user->forceFill([
                    'role' => 'creator',
                    'password' => Hash::make($temporaryPassword),
                    'must_change_password' => true,
                ])->save();
            }

            Creators::firstOrCreate(
                ['email' => $application->email],
                ['user_id' => $user->id, 'name' => $application->name, 'phone' => $application->phone]
            );

            $application->forceFill([
                'status' => EducatorApplication::STATUS_APPROVED,
                'user_id' => $user->id,
                'decided_at' => now(),
            ])->save();
        });

        $application->refresh();

        // Queued (ShouldQueue mailable): approval must not 500 if SMTP is slow/down.
        try {
            Mail::to($application->email)->queue((new EducatorApplicationApproved($application, $temporaryPassword))->afterCommit());
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('admin.educator-applications.show', $application)
            ->with('status', 'Application approved. Temporary credentials were emailed to the educator.');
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
