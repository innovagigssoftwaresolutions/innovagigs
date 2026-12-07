<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\User;
use Livewire\Component;

class Settings extends Component
{
    public function render()
    {
        // Read-only system overview from real data + environment.
        // No invented settings storage — just what the platform actually runs on.
        // Cached 10 min: 7 counts per render, no need for live precision here.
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

        return view('livewire.admin.settings', compact('stats', 'mail'))
            ->layout('components.layouts.admin', ['title' => 'Settings']);
    }
}
