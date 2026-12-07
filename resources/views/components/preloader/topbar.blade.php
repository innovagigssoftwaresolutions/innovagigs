{{-- Slim top progress bar for page-level transitions.
     Usage: <x-preloader.topbar /> once in the app layout.
     Never shown for button-level actions (those use inline spinners). --}}
<div id="ig-topbar" class="ig-topbar" aria-hidden="true">
    <div class="ig-topbar-fill"></div>
</div>

<script>
    (function () {
        if (window.__igTopbarBound) return;
        window.__igTopbarBound = true;

        // Always resolve fresh: Livewire navigate morphs may replace the node.
        function barEl() {
            return document.getElementById('ig-topbar');
        }

        function start() {
            var bar = barEl();
            if (!bar) return;
            bar.classList.remove('is-done');
            bar.classList.add('is-loading');
        }

        function done() {
            var bar = barEl();
            if (!bar) return;
            if (!bar.classList.contains('is-loading')) return;
            bar.classList.remove('is-loading');
            bar.classList.add('is-done');
            setTimeout(function () {
                var b = barEl();
                if (b) b.classList.remove('is-done');
            }, 350);
        }

        // Livewire SPA navigation
        document.addEventListener('livewire:navigate', start);
        document.addEventListener('livewire:navigated', done);
        // Full page loads
        window.addEventListener('beforeunload', start);
        window.addEventListener('pageshow', done);
    })();
</script>
