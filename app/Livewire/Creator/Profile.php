<?php

namespace App\Livewire\Creator;

use App\Models\CreatorEmailChangeRequest;
use App\Services\BachsService;
use App\Services\CreatorEmailChangeService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

class Profile extends Component
{
    use ResolvesCreator, WithFileUploads;

    public string $name = '';
    public string $country = 'NG';
    public string $phone = '';

    public string $bio = '';

    public $avatarUpload = null;

    // Secure email change form
    public string $newEmail = '';
    public string $currentPasswordForEmail = '';
    public string $oldEmailOtp = '';
    public string $newEmailOtp = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_if(! $user, 403);
        $profile = $this->creatorProfile();
        Gate::authorize('view', $profile);

        $this->name = $user->name;
        $this->country = $profile->countryCode();
        $this->phone = $profile->phone ?? '';
        $this->bio = $profile->bio ?? '';
    }

    public function updatedAvatarUpload(): void
    {
        $this->validateOnly('avatarUpload', ['avatarUpload' => 'image|max:2048']);
    }

    public function save(): void
    {
        $profile = $this->creatorProfile();

        Gate::authorize('update', $profile);

        $this->validate([
            'name' => 'required|string|max:255',
            'country' => ['required', 'string', 'size:2', 'regex:/^[A-Za-z]{2}$/'],
            'phone' => 'nullable|string|max:30',
            'bio' => 'nullable|string|max:1000',
            'avatarUpload' => 'nullable|image|max:2048',
        ]);

        $user = auth()->user();
        $user->forceFill(['name' => trim($this->name)])->save();

        $newCountry = strtoupper(trim($this->country));
        $hasApprovedKyc = $profile->isKycApproved();

        if ($hasApprovedKyc && $newCountry !== $profile->countryCode()) {
            $this->addError('country', 'Country is locked after KYC approval. Visit Identity Verification & Payouts to submit a country-change request.');
            return;
        }

        if (! \App\Support\Countries::isValid($newCountry)) {
            $this->addError('country', 'Please select a valid country from the list.');
            return;
        }

        $meta = is_array($profile->meta) ? $profile->meta : [];
        $authoritativeCountry = $hasApprovedKyc ? $profile->countryCode() : $newCountry;
        $meta['country'] = $authoritativeCountry;

        $data = [
            'name' => trim($this->name),
            'country' => $authoritativeCountry,
            'meta' => $meta,
            'phone' => trim($this->phone) ?: null,
            'bio' => trim($this->bio) ?: null,
        ];

        if ($this->avatarUpload) {
            $path = $this->avatarUpload->store('creator-avatars', 'public');
            if ($profile->avatar && str_contains($profile->avatar, 'creator-avatars/')) {
                $old = substr($profile->avatar, strpos($profile->avatar, 'creator-avatars/'));
                Storage::disk('public')->delete($old);
            }
            $data['avatar'] = Storage::disk('public')->url($path);
        }

        $profile->forceFill($data)->save();
        $this->avatarUpload = null;

        session()->flash('status', 'Your creator profile was updated.');
    }

    public function startEmailChange(CreatorEmailChangeService $service): void
    {
        $profile = $this->creatorProfile();
        Gate::authorize('update', $profile);

        $this->validate([
            'newEmail' => ['required', 'email', 'max:255'],
            'currentPasswordForEmail' => ['required', 'string'],
        ], [
            'currentPasswordForEmail.required' => 'Enter your current password to change your email.',
        ]);

        try {
            $req = $service->initiate($profile, auth()->user(), $this->currentPasswordForEmail, $this->newEmail);
            $this->currentPasswordForEmail = '';
            $this->oldEmailOtp = '';
            $this->newEmailOtp = '';

            $msg = $req->isAwaitingOldOtp()
                ? 'Because your account is KYC-verified, we sent a 6-digit authorization code to your current email address first.'
                : 'We sent a 6-digit verification code to your new email address. Enter it below to complete the change.';

            session()->flash('email_change_status', $msg);
        } catch (RuntimeException $e) {
            $this->addError('emailChange', $e->getMessage());
        }
    }

    public function verifyOldEmailOtp(CreatorEmailChangeService $service): void
    {
        $profile = $this->creatorProfile();
        Gate::authorize('update', $profile);

        $active = $this->activeEmailChangeRequest($profile->id);
        if (! $active) {
            $this->addError('emailChange', 'No active email change request found.');
            return;
        }

        try {
            $service->verifyOldEmailOtp($active, $profile->id, $this->oldEmailOtp);
            $this->oldEmailOtp = '';
            session()->flash('email_change_status', 'Current email authorized! We have now sent a 6-digit verification code to your new email address.');
        } catch (RuntimeException $e) {
            $this->addError('oldEmailOtp', $e->getMessage());
        }
    }

    public function verifyNewEmailOtp(CreatorEmailChangeService $service, BachsService $bachs): void
    {
        $profile = $this->creatorProfile();
        Gate::authorize('update', $profile);

        $active = $this->activeEmailChangeRequest($profile->id);
        if (! $active) {
            $this->addError('emailChange', 'No active email change request found.');
            return;
        }

        try {
            $service->verifyNewEmailOtpAndComplete($active, $profile->id, $this->newEmailOtp, $bachs);
            $this->newEmail = '';
            $this->newEmailOtp = '';
            $this->oldEmailOtp = '';
            auth()->user()->refresh();
            session()->flash('email_change_status', 'Your email address has been updated and verified.');
        } catch (RuntimeException $e) {
            $this->addError('newEmailOtp', $e->getMessage());
        }
    }

    public function resendEmailChangeOtp(CreatorEmailChangeService $service): void
    {
        $profile = $this->creatorProfile();
        Gate::authorize('update', $profile);

        $active = $this->activeEmailChangeRequest($profile->id);
        if (! $active) {
            $this->addError('emailChange', 'No active email change request found.');
            return;
        }

        try {
            $service->resendCurrentOtp($active, $profile->id);
            session()->flash('email_change_status', 'A new verification code has been sent.');
        } catch (RuntimeException $e) {
            $this->addError('emailChange', $e->getMessage());
        }
    }

    public function cancelEmailChange(CreatorEmailChangeService $service): void
    {
        $profile = $this->creatorProfile();
        Gate::authorize('update', $profile);

        if ($active = $this->activeEmailChangeRequest($profile->id)) {
            $service->cancel($active, $profile->id);
        }

        $this->newEmail = '';
        $this->currentPasswordForEmail = '';
        $this->oldEmailOtp = '';
        $this->newEmailOtp = '';
        session()->flash('email_change_status', 'Email change request cancelled.');
    }

    private function activeEmailChangeRequest(int $creatorId): ?CreatorEmailChangeRequest
    {
        return CreatorEmailChangeRequest::where('creator_id', $creatorId)
            ->whereNull('completed_at')
            ->whereNull('cancelled_at')
            ->latest('id')
            ->first();
    }

    public function render()
    {
        $profile = $this->creatorProfile();
        $countryLocked = $profile->isKycApproved();
        $activeEmailChange = $this->activeEmailChangeRequest($profile->id);

        return view('livewire.creator.profile', [
            'profile' => $profile,
            'countryLocked' => $countryLocked,
            'kycApproved' => $countryLocked,
            'activeEmailChange' => $activeEmailChange,
            'countries' => \App\Support\Countries::all(),
        ])->layout('components.layouts.creator', ['title' => 'Creator Profile']);
    }
}
