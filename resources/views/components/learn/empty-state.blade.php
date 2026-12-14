@props(['title' => 'Your learning journey starts here.', 'body' => 'Explore courses and start building your next skill.', 'action' => 'Explore courses', 'url' => null])

<div class="ig-card p-5 sm:p-10 md:p-14 text-center max-w-xl mx-auto">
    <div class="ig-thumb-fallback w-20 h-20 rounded-3xl mx-auto mb-5 flex items-center justify-center">
        <span class="text-3xl" aria-hidden="true">🎓</span>
    </div>
    <h2 class="ig-h2 text-xl">{{ $title }}</h2>
    <p class="ig-meta mt-2 text-[14.5px]">{{ $body }}</p>
    <a href="{{ $url ?? route('courses') }}" class="ig-btn ig-btn-primary mt-6">{{ $action }} <span aria-hidden="true">→</span></a>
</div>
