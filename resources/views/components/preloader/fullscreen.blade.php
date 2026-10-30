{{-- Full-screen boot preloader for real page loads only.
     Usage: <x-preloader.fullscreen /> once near the top of <body> in the learner layout.
     - Server-rendered, so it paints on the very first frame (slow networks see it, not a frozen screen).
     - Hides on window load / pageshow / Livewire navigated; failsafe timeout included.
     - Re-shows on Livewire SPA navigation starts. Never used for buttons or small updates. --}}
<div id="ig-boot" class="ig-boot" aria-hidden="true">
    <div class="ig-boot-inner">
        <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="ig-boot-logo">
        <p class="ig-boot-name">{{ config('app.name', 'Innovagigs') }}</p>
        <p class="ig-boot-msg">Loading your learning experience…</p>
        <div class="ig-boot-track" role="presentation"><span></span></div>
    </div>
</div>

<script>
    (function () {
        if (window.__igBootBound) return;
        window.__igBootBound = true;

        // NOTE: always resolve #ig-boot fresh. Livewire `wire:navigate`
        // morphs/replaces the layout DOM, so a cached element reference
        // points at a detached node after the first SPA transition and
        // `hide()` would never affect the visible overlay (stuck preloader).
        function bootEl() {
            return document.getElementById('ig-boot');
        }

        var failsafe = null;

        function hide() {
            var boot = bootEl();
            if (boot) boot.classList.add('is-hidden');
            if (failsafe) { clearTimeout(failsafe); failsafe = null; }
        }

        function show() {
            var boot = bootEl();
            if (boot) boot.classList.remove('is-hidden');
            if (failsafe) clearTimeout(failsafe);
            failsafe = setTimeout(hide, 9000);
        }

        // Initial page load (also covers slow first paint: failsafe from parse time).
        failsafe = setTimeout(hide, 9000);
        if (document.readyState === 'complete') hide();
        window.addEventListener('load', hide);
        window.addEventListener('pageshow', hide);
        document.addEventListener('DOMContentLoaded', hide);

        // Livewire SPA route transitions only.
        document.addEventListener('livewire:navigate', show);
        document.addEventListener('livewire:navigated', hide);
        // Safety net: if a morph swaps in a fresh (visible) #ig-boot,
        // the navigated handler above hides the CURRENT node.
    })();
</script>
