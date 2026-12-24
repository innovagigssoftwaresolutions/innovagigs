<?php

namespace App\Livewire\Admin\Withdrawals;

use App\Jobs\ReconcileWithdrawalsJob;
use App\Models\Withdrawal;
use App\Services\BachsService;
use App\Services\WithdrawalService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use RuntimeException;

class Index extends Component
{
    public string $statusFilter = 'all';
    /** @var array<int, string> */
    public array $rejectionReasons = [];

    public function approve(int $withdrawalId, WithdrawalService $service): void
    {
        $admin = $this->authorizePrimaryAdmin();
        $withdrawal = Withdrawal::findOrFail($withdrawalId);

        try {
            $service->approve($withdrawal, $admin->id);
            session()->flash('status', "Withdrawal {$withdrawal->internal_reference} approved.");
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function reject(int $withdrawalId, WithdrawalService $service): void
    {
        $admin = $this->authorizePrimaryAdmin();
        $reason = trim((string) ($this->rejectionReasons[$withdrawalId] ?? ''));
        if ($reason === '') {
            $this->addError("rejectionReasons.{$withdrawalId}", 'Please provide a rejection reason.');
            return;
        }

        $withdrawal = Withdrawal::findOrFail($withdrawalId);

        try {
            $service->reject($withdrawal, $admin->id, $reason);
            unset($this->rejectionReasons[$withdrawalId]);
            session()->flash('status', "Withdrawal {$withdrawal->internal_reference} rejected and any reserved funds restored.");
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function processPayout(int $withdrawalId, WithdrawalService $service, BachsService $bachs): void
    {
        $admin = $this->authorizePrimaryAdmin();
        $withdrawal = Withdrawal::findOrFail($withdrawalId);

        try {
            $service->process($withdrawal, $bachs, $admin->id);
            session()->flash('status', "Withdrawal {$withdrawal->internal_reference} submitted to Bachs.");
        } catch (\Throwable $e) {
            session()->flash('error', 'Payout submission failed or timed out: '.$e->getMessage().' If status is SUBMITTING, wait for reconciliation before taking action.');
        }
    }

    public function reconcileNow(BachsService $bachs, WithdrawalService $service): void
    {
        $this->authorizePrimaryAdmin();

        try {
            (new ReconcileWithdrawalsJob())->handle($bachs, $service);
            session()->flash('status', 'Withdrawal reconciliation completed against Bachs.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Reconciliation error: '.$e->getMessage());
        }
    }

    public function clawbackTransfer(int $withdrawalId, WithdrawalService $service, BachsService $bachs): void
    {
        $admin = $this->authorizePrimaryAdmin();
        $withdrawal = Withdrawal::findOrFail($withdrawalId);

        try {
            $clawbackId = $service->clawbackTransfer($withdrawal, $bachs, $admin->id);
            session()->flash('status', "Clawed back transfer for {$withdrawal->internal_reference} (Bachs transfer {$clawbackId}).");
        } catch (\Throwable $e) {
            session()->flash('error', 'Transfer clawback failed: '.$e->getMessage());
        }
    }

    private function authorizePrimaryAdmin()
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin() && $user->isPrimaryAdmin() && ! $user->isSuspended(), 403);

        return $user;
    }

    public function render()
    {
        $this->authorizePrimaryAdmin();

        $query = Withdrawal::with(['creator:id,name,email', 'payoutProfile:id,gateway_destination_id,currency'])
            ->latest('id');

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        $auditLogs = DB::table('financial_audit_logs')
            ->leftJoin('users', 'users.id', '=', 'financial_audit_logs.actor_id')
            ->select('financial_audit_logs.*', 'users.name as actor_name', 'users.email as actor_email')
            ->orderByDesc('financial_audit_logs.id')
            ->limit(25)
            ->get();

        return view('livewire.admin.withdrawals.index', [
            'withdrawals' => $query->take(50)->get(),
            'auditLogs' => $auditLogs,
        ])->layout('components.layouts.admin', ['title' => 'Withdrawals']);
    }
}
