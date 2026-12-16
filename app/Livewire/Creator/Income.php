<?php

namespace App\Livewire\Creator;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Wallet;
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
                ->with(['course', 'payment:id,currency'])
                ->latest('purchased_at')
                ->take(30)
                ->get()
            : collect();

        $wallets = Wallet::where('creator_id', $creator->id)->orderBy('currency')->get();
        $earningsByCurrency = Payment::query()
            ->where('creator_id', $creator->id)
            ->where('status', Payment::SUCCESSFUL)
            ->whereNotNull('settlement_currency')
            ->selectRaw('settlement_currency, SUM(educator_net) AS total')
            ->groupBy('settlement_currency')
            ->pluck('total', 'settlement_currency');

        return view('livewire.creator.income', [
            'enrollments' => $enrollments,
            'wallets' => $wallets,
            'earningsByCurrency' => $earningsByCurrency,
        ])->layout('components.layouts.creator', ['title' => 'Income']);
    }
}
