<?php

namespace App\Livewire\Creator;

use App\Models\Enrollment;
use App\Models\Payment;
use Livewire\Component;
use Livewire\WithPagination;

class Purchases extends Component
{
    use ResolvesCreator, WithPagination;

    public function render()
    {
        $creator = $this->creatorProfile();
        $courseIds = $creator->courses()->pluck('courses.id');

        $enrollments = $courseIds->isNotEmpty()
            ? Enrollment::whereIn('course_id', $courseIds)
                ->whereHas('payment', fn ($query) => $query->where('status', Payment::SUCCESSFUL))
                ->with([
                    'course:id,name,slug',
                    'user:id,name,email',
                    'payment:id,currency,gateway_environment,gross_amount,actual_collected_amount,processing_fee,processing_fee_currency,processing_fee_bearer,commission_percentage,commission_amount,educator_net,settlement_amount,settlement_currency,status,internal_reference,gateway_charge_id,succeeded_at',
                ])
                ->latest('purchased_at')
                ->paginate(20)
            : Enrollment::whereRaw('1 = 0')->paginate(20);

        return view('livewire.creator.purchases', compact('enrollments'))
            ->layout('components.layouts.creator', ['title' => 'Purchases']);
    }
}
