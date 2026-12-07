<?php

namespace App\Livewire\Creator;

use App\Models\Enrollment;
use Livewire\Component;

class Income extends Component
{
    use ResolvesCreator;

    public function render()
    {
        $creator = $this->creatorProfile();
        $courseIds = $creator->courses()->pluck('courses.id');

        $enrollments = $courseIds->isNotEmpty()
            ? Enrollment::whereIn('course_id', $courseIds)
                ->where('active', true)
                ->with('course')
                ->latest('purchased_at')
                ->take(30)
                ->get()
            : collect();

        $total = (float) $enrollments->sum('price_paid');

        return view('livewire.creator.income', [
            'enrollments' => $enrollments,
            'total' => $total,
            'available' => $total, // no payout system yet — everything earned is shown as available
        ])->layout('components.layouts.creator', ['title' => 'Income']);
    }
}
