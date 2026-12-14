<section aria-label="Learning statistics">
    <h2 class="ig-h2 text-lg mb-4">Your progress</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        <x-learn.stat icon="📚" :value="formatNumber($stats['in_progress'] ?? 0)" label="In progress" />
        <x-learn.stat icon="🎓" :value="formatNumber($stats['completed'] ?? 0)" label="Completed" />
        <x-learn.stat icon="✓" :value="formatNumber($stats['lessons'] ?? 0)" label="Lessons done" />
        <x-learn.stat icon="🔥" :value="formatNumber($stats['streak'] ?? 0)" label="Day streak" />
        <x-learn.stat icon="⏱" :value="($stats['minutes'] ?? 0) >= 60 ? round(($stats['minutes'] ?? 0) / 60, 1) . 'h' : ($stats['minutes'] ?? 0) . 'm'" label="Learning time" />
    </div>
</section>
