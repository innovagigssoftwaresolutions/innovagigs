<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Creators extends Model
{
    use HasFactory;

    protected $table = 'creators';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'kyc_verified_email',
        'kyc_email_verified_at',
        'country',
        'country_verified_at',
        'country_reconciliation_required',
        'country_change_requested_to',
        'country_change_reason',
        'country_change_requested_at',
        'phone',
        'bio',
        'balance',
        'avatar',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'kyc_email_verified_at' => 'datetime',
        'country_verified_at' => 'datetime',
        'country_reconciliation_required' => 'boolean',
        'country_change_requested_at' => 'datetime',
    ];

    public function courses()
    {
        return $this->hasMany(Course::class, 'creator_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bachsAccount()
    {
        return $this->hasOne(CreatorBachsAccount::class, 'creator_id');
    }

    public function kycSubmissions()
    {
        return $this->hasMany(EducatorKycSubmission::class, 'creator_id');
    }

    public function payoutProfiles()
    {
        return $this->hasMany(EducatorPayoutProfile::class, 'creator_id');
    }

    public function personalEmail(): string
    {
        $userEmail = $this->relationLoaded('user')
            ? $this->user?->email
            : $this->user()->value('email');

        return trim((string) ($userEmail ?: $this->email));
    }

    /**
     * True only when the educator has completed server-side KYC OTP
     * confirmation for their current registered personal email address.
     */
    public function hasConfirmedKycEmail(): bool
    {
        $current = strtolower($this->personalEmail());
        $verified = strtolower(trim((string) $this->kyc_verified_email));

        return $this->kyc_email_verified_at !== null
            && $current !== ''
            && $verified === $current;
    }

    /**
     * Explicitly selected authoritative country (null if never chosen).
     * Never silently defaults to Nigeria for KYC onboarding.
     */
    public function selectedCountryCode(): ?string
    {
        if (is_string($this->country) && preg_match('/^[A-Za-z]{2}$/', trim($this->country)) === 1) {
            return strtoupper(trim($this->country));
        }

        $meta = is_array($this->meta) ? $this->meta : [];
        $metaCountry = strtoupper(trim((string) ($meta['country'] ?? '')));

        return preg_match('/^[A-Z]{2}$/', $metaCountry) === 1 ? $metaCountry : null;
    }

    /**
     * Authoritative country code for pricing/wallets, falling back to NG only
     * for legacy records that predate explicit country selection.
     */
    public function countryCode(): string
    {
        return $this->selectedCountryCode() ?? 'NG';
    }

    public function isNigerian(): bool
    {
        return $this->countryCode() === 'NG';
    }

    public function allowedWalletCurrencies(): array
    {
        $selected = $this->selectedCountryCode();
        if ($selected === null) {
            return ['NGN', 'USD']; // Legacy fallback only; KYC requires explicit selection
        }

        return \App\Support\Countries::allowedCurrencies($selected);
    }

    public function hasCountryMismatch(): bool
    {
        if ($this->country_reconciliation_required) {
            return true;
        }

        $bachsCountry = $this->bachsAccount?->country;
        $selected = $this->selectedCountryCode();

        if ($bachsCountry && $selected && strtoupper($bachsCountry) !== $selected) {
            return true;
        }

        return false;
    }

    public function isKycApproved(): bool
    {
        if ($this->hasCountryMismatch()) {
            return false;
        }

        $bachs = $this->bachsAccount;
        if ($bachs && $bachs->verification_status === CreatorBachsAccount::STATUS_APPROVED) {
            return true;
        }

        $latest = EducatorKycSubmission::where('creator_id', $this->id)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->first();

        return $latest !== null
            && $latest->status === 'approved'
            && strtoupper((string) $latest->country) === $this->countryCode();
    }

    /**
     * Display name resolves through the linked user account,
     * falling back to the stored name column for legacy rows.
     *
     * NOTE: never queries the database here — this accessor can run
     * inside loops (course cards, review lists). Callers that need the
     * live user name should eager-load `user` instead.
     */
    public function getNameAttribute(): string
    {
        if ($this->relationLoaded('user') && $this->user) {
            return $this->user->name;
        }

        if (! empty($this->attributes['name'])) {
            return $this->attributes['name'];
        }

        $meta = is_array($this->meta) ? $this->meta : [];

        return $meta['name'] ?? 'Instructor';
    }
}
