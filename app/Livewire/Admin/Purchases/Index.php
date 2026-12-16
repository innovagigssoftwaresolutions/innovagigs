<?php

namespace App\Livewire\Admin\Purchases;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = 'all';

    public string $course = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCourse(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        // Enrollments ARE the purchase/order records — no duplicate storage.
        $purchases = Enrollment::query()
            ->with(['user:id,name,email', 'course:id,name,creator_id', 'course.creator:id,name', 'payment:id,currency,gateway_environment'])
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                    ->orWhereHas('course', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->when($this->status === 'active', fn ($q) => $q->where('active', true))
            ->when($this->status === 'inactive', fn ($q) => $q->where('active', false))
            ->when($this->course !== 'all', fn ($q) => $q->where('course_id', (int) $this->course))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $courses = Course::orderBy('name')->get(['id', 'name']);
        $settledSales = Payment::query()
            ->where('status', Payment::SUCCESSFUL)
            ->whereNotNull('settlement_currency')
            ->select('gateway_environment', 'settlement_currency')
            ->selectRaw('SUM(settlement_amount) AS total')
            ->groupBy('gateway_environment', 'settlement_currency')
            ->get();

        return view('livewire.admin.purchases.index', compact('purchases', 'courses', 'settledSales'))
            ->layout('components.layouts.admin', ['title' => 'Purchases']);
    }
}
