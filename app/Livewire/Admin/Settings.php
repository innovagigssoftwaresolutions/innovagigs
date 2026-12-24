<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\FinancialSettings;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Settings extends Component
{
    public string $cresciasPercentage = '20.00';
    public string $educatorPercentage = '80.00';

    public string $minWithdrawalNgn = '100.00';
    public string $maxWithdrawalNgn = '';
    public string $minWithdrawalUsd = '100.00';
    public string $maxWithdrawalUsd = '';

    public int|string $newEducatorHoldDays = 0;
    public int|string $destinationCoolingHours = 0;
    public bool $strictBankNameMatch = true;

    public function mount(): void
    {
        $this->loadFinancialSettings();
    }

    public function updatedCresciasPercentage(): void
    {
        if (is_numeric($this->cresciasPercentage)) {
            $val = max(0.0, min(100.0, (float) $this->cresciasPercentage));
            $this->educatorPercentage = number_format(100.0 - $val, 2, '.', '');
        }
    }

    public function updatedEducatorPercentage(): void
    {
        if (is_numeric($this->educatorPercentage)) {
            $val = max(0.0, min(100.0, (float) $this->educatorPercentage));
            $this->cresciasPercentage = number_format(100.0 - $val, 2, '.', '');
        }
    }

    public function saveFinancialSettings(): void
    {
        $admin = auth()->user();
        abort_unless($admin && $admin->isAdmin() && $admin->isPrimaryAdmin() && ! $admin->isSuspended(), 403);

        $validated = $this->validate([
            'cresciasPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'educatorPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'minWithdrawalNgn' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'maxWithdrawalNgn' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'minWithdrawalUsd' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'maxWithdrawalUsd' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'newEducatorHoldDays' => ['required', 'integer', 'min:0', 'max:90'],
            'destinationCoolingHours' => ['required', 'integer', 'min:0', 'max:168'],
            'strictBankNameMatch' => ['boolean'],
        ]);

        $commission = bcadd((string) $validated['cresciasPercentage'], '0', 2);
        $educator = bcsub('100.00', $commission, 2);

        $minNgn = bcadd((string) $validated['minWithdrawalNgn'], '0', 2);
        $maxNgnRaw = $validated['maxWithdrawalNgn'];
        $maxNgn = ($maxNgnRaw !== null && $maxNgnRaw !== '' && bccomp((string) $maxNgnRaw, '0', 2) > 0)
            ? bcadd((string) $maxNgnRaw, '0', 2)
            : '0.00';

        if (bccomp($maxNgn, '0.00', 2) > 0 && bccomp($maxNgn, $minNgn, 2) < 0) {
            $this->addError('maxWithdrawalNgn', 'Maximum NGN withdrawal must be greater than or equal to the minimum.');
            return;
        }

        $minUsd = bcadd((string) $validated['minWithdrawalUsd'], '0', 2);
        $maxUsdRaw = $validated['maxWithdrawalUsd'];
        $maxUsd = ($maxUsdRaw !== null && $maxUsdRaw !== '' && bccomp((string) $maxUsdRaw, '0', 2) > 0)
            ? bcadd((string) $maxUsdRaw, '0', 2)
            : '0.00';

        if (bccomp($maxUsd, '0.00', 2) > 0 && bccomp($maxUsd, $minUsd, 2) < 0) {
            $this->addError('maxWithdrawalUsd', 'Maximum USD withdrawal must be greater than or equal to the minimum.');
            return;
        }

        $before = FinancialSettings::snapshot();

        DB::transaction(function () use ($commission, $minNgn, $maxNgn, $minUsd, $maxUsd, $validated, $before, $admin) {
            FinancialSettings::set('commission_percentage', number_format((float) $commission, 4, '.', ''));
            FinancialSettings::set('min_withdrawal_ngn', $minNgn);
            FinancialSettings::set('max_withdrawal_ngn', $maxNgn);
            FinancialSettings::set('min_withdrawal_usd', $minUsd);
            FinancialSettings::set('max_withdrawal_usd', $maxUsd);
            FinancialSettings::set('new_educator_hold_days', (string) (int) $validated['newEducatorHoldDays']);
            FinancialSettings::set('destination_cooling_hours', (string) (int) $validated['destinationCoolingHours']);
            FinancialSettings::set('strict_bank_name_match', $this->strictBankNameMatch ? '1' : '0');

            DB::table('financial_audit_logs')->insert([
                'actor_id' => $admin->id,
                'action' => 'financial_settings.updated',
                'subject_type' => 'financial_settings',
                'subject_id' => 0,
                'before' => json_encode($before),
                'after' => json_encode(FinancialSettings::snapshot()),
                'reason' => 'Primary admin updated revenue split, withdrawal limits, and payout safety settings',
                'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->cresciasPercentage = $commission;
        $this->educatorPercentage = $educator;
        $this->loadFinancialSettings();

        session()->flash('financial_settings_status', 'Financial settings saved and recorded in audit logs.');
    }

    private function loadFinancialSettings(): void
    {
        $this->cresciasPercentage = bcadd(FinancialSettings::commissionPercentage(), '0', 2);
        $this->educatorPercentage = FinancialSettings::educatorSharePercentage();
        $this->minWithdrawalNgn = FinancialSettings::minWithdrawal('NGN');
        $this->maxWithdrawalNgn = FinancialSettings::maxWithdrawal('NGN') ?? '';
        $this->minWithdrawalUsd = FinancialSettings::minWithdrawal('USD');
        $this->maxWithdrawalUsd = FinancialSettings::maxWithdrawal('USD') ?? '';
        $this->newEducatorHoldDays = FinancialSettings::newEducatorHoldDays();
        $this->destinationCoolingHours = FinancialSettings::destinationCoolingHours();
        $this->strictBankNameMatch = FinancialSettings::strictBankNameMatch();
    }

    public function render()
    {
        $stats = \Illuminate\Support\Facades\Cache::remember('admin:settings_stats', 600, function () {
            return [
                'users' => User::count(),
                'admins' => User::where('role', 'admin')->count(),
                'creators' => Creators::count(),
                'courses' => Course::count(),
                'enrollments' => Enrollment::count(),
                'reviews' => CourseReviews::count(),
                'pending_applications' => EducatorApplication::where('status', EducatorApplication::STATUS_PENDING)->count(),
            ];
        });

        $mail = [
            'mailer' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'from' => config('mail.from.address'),
        ];

        $isPrimaryAdmin = (bool) (auth()->user()?->isPrimaryAdmin() && ! auth()->user()?->isSuspended());

        return view('livewire.admin.settings', compact('stats', 'mail', 'isPrimaryAdmin'))
            ->layout('components.layouts.admin', ['title' => 'Settings']);
    }
}
