<?php

namespace App\Livewire\Admin\Kyc;

use App\Models\CreatorBachsAccount;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Services\BachsKycService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use RuntimeException;

class Index extends Component
{
    public array $rejectionReasons = [];

    public function approveKyc(int $submissionId): void
    {
        $admin = $this->authorizePrimaryAdmin();

        $submission = EducatorKycSubmission::with('creator')->findOrFail($submissionId);
        if ($submission->status !== 'pending') {
            return;
        }

        if ($submission->creator && strtoupper($submission->country) !== $submission->creator->countryCode()) {
            session()->flash('error', 'Cannot approve KYC: submitted country does not match creator profile country.');
            return;
        }

        $submission->update([
            'status' => 'approved',
            'rejection_reason' => null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->audit($admin->id, 'kyc.approved', EducatorKycSubmission::class, $submission->id, ['status' => 'pending'], ['status' => 'approved'], 'Approved by primary admin');
        session()->flash('status', 'KYC submission approved.');
    }

    public function rejectKyc(int $submissionId): void
    {
        $admin = $this->authorizePrimaryAdmin();

        $reason = trim((string) ($this->rejectionReasons[$submissionId] ?? ''));
        if ($reason === '') {
            $this->addError("rejectionReasons.{$submissionId}", 'Please provide a rejection reason.');
            return;
        }

        $submission = EducatorKycSubmission::findOrFail($submissionId);
        if ($submission->status !== 'pending') {
            return;
        }

        $submission->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->audit($admin->id, 'kyc.rejected', EducatorKycSubmission::class, $submission->id, ['status' => 'pending'], ['status' => 'rejected'], $reason);
        unset($this->rejectionReasons[$submissionId]);
        session()->flash('status', 'KYC submission rejected.');
    }

    public function approvePayoutProfile(int $profileId): void
    {
        $admin = $this->authorizePrimaryAdmin();

        $profile = EducatorPayoutProfile::findOrFail($profileId);
        $before = ['status' => $profile->status, 'is_usable' => $profile->is_usable];

        $profile->update([
            'status' => 'approved',
            'is_usable' => true,
            'approved_at' => now(),
        ]);

        $this->audit($admin->id, 'payout_profile.approved', EducatorPayoutProfile::class, $profile->id, $before, ['status' => 'approved', 'is_usable' => true], 'Approved by primary admin');
        session()->flash('status', 'Payout destination approved and marked usable.');
    }

    public function disablePayoutProfile(int $profileId): void
    {
        $admin = $this->authorizePrimaryAdmin();

        $profile = EducatorPayoutProfile::findOrFail($profileId);
        $before = ['status' => $profile->status, 'is_usable' => $profile->is_usable];

        $profile->update([
            'status' => 'disabled',
            'is_usable' => false,
        ]);

        $this->audit($admin->id, 'payout_profile.disabled', EducatorPayoutProfile::class, $profile->id, $before, ['status' => 'disabled', 'is_usable' => false], 'Disabled by primary admin');
        session()->flash('status', 'Payout destination disabled.');
    }

    private function authorizePrimaryAdmin()
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin() && $user->isPrimaryAdmin() && ! $user->isSuspended(), 403);

        return $user;
    }

    private function audit(int $actorId, string $action, string $type, int $id, array $before, array $after, string $reason): void
    {
        DB::table('financial_audit_logs')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'before' => json_encode($before),
            'after' => json_encode($after),
            'reason' => $reason,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function syncBachsAccount(int $creatorId, BachsKycService $kycService): void
    {
        $admin = $this->authorizePrimaryAdmin();
        $creator = Creators::with('bachsAccount')->findOrFail($creatorId);

        try {
            $account = $kycService->syncAccountStatus($creator, null, $admin->id);
            $kycService->syncPayoutDestinations($creator);
            session()->flash('status', "Synced {$creator->name} from Bachs: {$account->statusLabel()}.");
        } catch (RuntimeException $e) {
            session()->flash('error', 'Bachs sync failed: '.$e->getMessage());
        }
    }

    public function render()
    {
        $this->authorizePrimaryAdmin();

        $bachsAccounts = CreatorBachsAccount::with('creator:id,name,email,country,country_reconciliation_required,country_change_requested_to,country_change_reason,meta')
            ->latest('updated_at')
            ->take(50)
            ->get();

        $reconciliationCreators = Creators::where('country_reconciliation_required', true)
            ->with('bachsAccount')
            ->latest('updated_at')
            ->take(30)
            ->get();

        $submissions = EducatorKycSubmission::with('creator:id,name,email,country,meta')
            ->latest('submitted_at')
            ->latest('id')
            ->take(50)
            ->get();

        $payoutProfiles = EducatorPayoutProfile::with('creator:id,name,email')
            ->latest('id')
            ->take(50)
            ->get();

        return view('livewire.admin.kyc.index', [
            'bachsAccounts' => $bachsAccounts,
            'reconciliationCreators' => $reconciliationCreators,
            'submissions' => $submissions,
            'payoutProfiles' => $payoutProfiles,
        ])->layout('components.layouts.admin', ['title' => 'KYC & Payout Accounts']);
    }
}
