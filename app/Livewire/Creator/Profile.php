<?php

namespace App\Livewire\Creator;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Profile extends Component
{
    use ResolvesCreator, WithFileUploads;

    public string $name = '';
    public string $country = 'NG';
    public string $phone = '';

    public string $bio = '';

    public $avatarUpload = null;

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

    public function render()
    {
        $profile = $this->creatorProfile();
        $countryLocked = $profile->isKycApproved();

        return view('livewire.creator.profile', [
            'profile' => $profile,
            'countryLocked' => $countryLocked,
            'countries' => \App\Support\Countries::all(),
        ])->layout('components.layouts.creator', ['title' => 'Creator Profile']);
    }
}
