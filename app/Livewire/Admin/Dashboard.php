<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        // Cached 5 min: 9 counts + 2 lists per render. Admin stats may lag
        // ≤5 min in production; TTL is the invalidation (writes are frequent
        // across many models, so observer fan-out is not worth it here).
        $stats = Cache::remember('admin:dashboard:v2', 300, function () {
            return [
                'totalUsers' => User::where('role', 'user')->count(),
                'totalCreators' => Creators::count(),
                'publishedCourses' => Course::visible()->count(),
                'pendingCourses' => Course::where('moderation_status', Course::STATUS_PENDING_REVIEW)->count(),
                'purchaseCount' => Enrollment::where('active', true)->count(),
                'settledSalesByEnvironment' => Payment::query()
                    ->where('status', Payment::SUCCESSFUL)
                    ->whereNotNull('settlement_currency')
                    ->select('gateway_environment', 'settlement_currency')
                    ->selectRaw('SUM(settlement_amount) AS total')
                    ->groupBy('gateway_environment', 'settlement_currency')
                    ->get()
                    ->toArray(),
                'reviewsCount' => CourseReviews::whereNull('hidden_at')->count(),
                'suspendedUsers' => User::whereNotNull('suspended_at')->where('role', '!=', 'admin')->count(),
                'suspendedCourses' => Course::whereNotNull('suspended_at')->count(),
                'pendingApplications' => EducatorApplication::where('status', EducatorApplication::STATUS_PENDING)->count(),
            ];
        });

        $totalUsers = $stats['totalUsers'];
        $totalCreators = $stats['totalCreators'];
        $publishedCourses = $stats['publishedCourses'];
        $pendingCourses = $stats['pendingCourses'];
        $purchaseCount = $stats['purchaseCount'];
        $settledSalesByEnvironment = $stats['settledSalesByEnvironment'];
        $reviewsCount = $stats['reviewsCount'];
        $suspendedUsers = $stats['suspendedUsers'];
        $suspendedCourses = $stats['suspendedCourses'];
        $pendingApplications = $stats['pendingApplications'];

        $recentPurchases = Enrollment::with(['user:id,name,email', 'course:id,name', 'payment:id,currency,gateway_environment'])
            ->latest()
            ->take(8)
            ->get();

        $recentUsers = User::latest()->take(6)->get(['id', 'name', 'email', 'role', 'suspended_at', 'created_at']);

        return view('livewire.admin.dashboard', compact(
            'totalUsers', 'totalCreators', 'publishedCourses', 'pendingCourses', 'purchaseCount',
            'settledSalesByEnvironment', 'reviewsCount', 'suspendedUsers', 'suspendedCourses',
            'pendingApplications', 'recentPurchases', 'recentUsers'
        ))->layout('components.layouts.admin', ['title' => 'Admin Dashboard']);
    }
}
