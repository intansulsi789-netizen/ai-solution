{{--
    Optimasi performa umum untuk halaman publik. Sertakan tepat sebelum </body>:
      @include('partials.perf')

    1. Semua perangkat: bagian (section/footer) yang berada di luar layar diberi class
       .anim-offscreen, sehingga animasinya dijeda sampai bagian itu mendekati layar.
    2. Tablet & HP: efek kaca (backdrop-filter) dimatikan kecuali pada navbar/menu, dan
       animasi dekoratif yang berulang tanpa henti dibekukan. Pengecualian: PERF_KEEP_RUNNING.
--}}
<style>
    .anim-offscreen,
    .anim-offscreen *,
    .anim-offscreen *::before,
    .anim-offscreen *::after {
        animation-play-state: paused !important;
    }

    @media (max-width: 1024px), (hover: none) and (pointer: coarse) {
        *:not(.navbar):not(.nav-mobile-menu) {
            -webkit-backdrop-filter: none !important;
            backdrop-filter: none !important;
        }
    }
</style>
<script>
    (function () {
        // 1) Jeda animasi di bagian yang tidak terlihat
        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    entry.target.classList.toggle('anim-offscreen', !entry.isIntersecting);
                });
            }, { rootMargin: '200px 0px' });

            document.querySelectorAll('section, footer').forEach(function (el) {
                observer.observe(el);
            });
        }

        // 2) Tablet & HP: bekukan animasi dekoratif yang berulang tanpa henti
        var isLowPower = window.matchMedia &&
            matchMedia('(max-width: 1024px), (hover: none) and (pointer: coarse)').matches;
        if (!isLowPower || typeof document.getAnimations !== 'function') return;

        // Animasi yang tetap jalan karena bagian dari fungsi/konten, bukan sekadar dekorasi
        var PERF_KEEP_RUNNING = '.logo-marquee-track, .page-loader, .page-loader *';

        function freezeDecorativeAnimations() {
            document.getAnimations().forEach(function (animation) {
                var effect = animation.effect;
                if (!effect || !effect.target || typeof effect.getTiming !== 'function') return;
                if (effect.getTiming().iterations !== Infinity) return; // animasi masuk (sekali jalan) dibiarkan
                var el = effect.target;
                if (el.nodeType !== 1 || (el.closest && el.closest(PERF_KEEP_RUNNING))) return;
                animation.pause();
            });
        }

        if (document.readyState === 'complete') {
            freezeDecorativeAnimations();
        } else {
            window.addEventListener('load', freezeDecorativeAnimations, { once: true });
        }
    })();
</script>
