<?php

namespace App\Livewire\Educator;

use App\Mail\EducatorApplicationReceived;
use App\Models\EducatorApplication;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class ApplicationForm extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public bool $submitted = false;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
        ];
    }

    public function submit(): void
    {
        $this->validate();

        // Prevent duplicate pending applications for the same email.
        $existing = EducatorApplication::where('email', $this->email)
            ->where('status', EducatorApplication::STATUS_PENDING)
            ->first();

        if (! $existing) {
            $existing = EducatorApplication::create([
                'name' => trim($this->name),
                'email' => strtolower(trim($this->email)),
                'phone' => trim($this->phone),
                'status' => EducatorApplication::STATUS_PENDING,
            ]);

            // Queued: never block the form submit on SMTP latency.
            Mail::to($existing->email)->queue((new EducatorApplicationReceived($existing))->afterCommit());

            \App\Services\CresciasNotifier::newEducatorApplicationToAdmin($existing);
        }

        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.educator.application-form');
    }
}
