<?php

namespace App\Livewire\Admin\Administrators;

use App\Models\User;
use Livewire\Component;

class Index extends Component
{
    public function demote(int $id): void
    {
        $target = User::findOrFail($id);

        // Policy-guarded (UserPolicy::manageAdmins) with friendly flash UX.
        if (\Illuminate\Support\Facades\Gate::denies('manageAdmins', $target)) {
            session()->flash('error', 'You do not have permission to demote this account.');

            return;
        }

        // Primary admin: never demoted, never removed from the admin role.
        if ($target->isPrimaryAdmin()) {
            session()->flash('error', 'The primary admin account cannot be demoted.');

            return;
        }

        if ($target->id === auth()->id()) {
            session()->flash('error', 'You cannot demote your own account.');

            return;
        }

        $target->forceFill(['role' => 'user'])->save();

        session()->flash('status', $target->name.' was demoted to a customer account.');
    }

    public function suspend(int $id): void
    {
        $target = User::findOrFail($id);

        if (\Illuminate\Support\Facades\Gate::denies('suspend', $target)) {
            session()->flash('error', 'This admin account cannot be suspended.');

            return;
        }

        if ($target->isPrimaryAdmin() || $target->id === auth()->id()) {
            session()->flash('error', 'This admin account cannot be suspended.');

            return;
        }

        $target->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Suspended by admin'])->save();

        session()->flash('status', $target->name.' was suspended.');
    }

    public function unsuspend(int $id): void
    {
        $target = User::findOrFail($id);

        if (\Illuminate\Support\Facades\Gate::denies('suspend', $target)) {
            session()->flash('error', 'You do not have permission to unsuspend this account.');

            return;
        }

        $target->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

        session()->flash('status', $target->name.' was unsuspended.');
    }

    public function render()
    {
        $admins = User::where('role', 'admin')->latest()->get();

        return view('livewire.admin.administrators.index', compact('admins'))
            ->layout('components.layouts.admin', ['title' => 'Administrators']);
    }
}
