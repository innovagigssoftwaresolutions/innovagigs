<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $users = User::query()
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($this->status === 'suspended', fn ($q) => $q->whereNotNull('suspended_at'))
            ->when($this->status === 'active', fn ($q) => $q->whereNull('suspended_at'))
            ->when($this->status === 'customers', fn ($q) => $q->where('role', 'user'))
            ->when($this->status === 'creators', fn ($q) => $q->where('role', 'creator'))
            ->when($this->status === 'admins', fn ($q) => $q->where('role', 'admin'))
            ->withCount('enrollments')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('livewire.admin.users.index', compact('users'))
            ->layout('components.layouts.admin', ['title' => 'Customers']);
    }
}
