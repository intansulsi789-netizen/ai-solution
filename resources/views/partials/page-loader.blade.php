{{--
    Layar transisi saat kembali ke beranda dari halaman lain (Wawasan, artikel, detail layanan).

    Pakai dua kali di setiap halaman publik:
      @include('partials.page-loader', ['part' => 'head'])  -> di dalam <head>
      @include('partials.page-loader', ['part' => 'body'])  -> tepat setelah <body>

    Alur:
      1. Di halaman lain, klik link ke beranda ("/" atau "/#section") memunculkan layar ini,
         lalu browser pindah halaman.
      2. Di beranda, layar ini sudah tampil sejak awal render, menunggu halaman selesai dimuat
         (minimal PT_MIN_MS), memposisikan halaman ke #section tujuan tanpa animasi, lalu memudar.
--}}
@if(($part ?? 'body') === 'head')
<style>
    .page-loader {
        position: fixed;
        inset: 0;
        z-index: 2147483000;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 22px;
        background:
            radial-gradient(circle at 50% 42%, rgba(0, 212, 255, 0.10), transparent 55%),
            radial-gradient(circle at 50% 60%, rgba(124, 58, 237, 0.10), transparent 60%),
            #020818;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.35s ease, visibility 0s linear 0.35s;
    }
    html.pt-loading .page-loader {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transition: opacity 0.22s ease;
    }
    .page-loader-ring {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: conic-gradient(from 0deg, rgba(0, 212, 255, 0) 0deg, #00d4ff 200deg, #7c3aed 360deg);
        -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px));
        mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px));
        animation: page-loader-spin 0.9s linear infinite;
    }
    .page-loader-brand {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 18px;
        font-weight: 800;
        letter-spacing: -0.3px;
        background: linear-gradient(135deg, #ffffff 0%, #a78bfa 50%, #00d4ff 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .page-loader-text {
        margin-top: -14px;
        font-family: 'Inter', sans-serif;
        font-size: 13px;
        letter-spacing: 0.4px;
        color: rgba(255, 255, 255, 0.6);
    }
    html[data-theme="light"] .page-loader { background: #f8fafc; }
    html[data-theme="light"] .page-loader-brand {
        background: linear-gradient(135deg, #0f172a 0%, #7c3aed 50%, #0284c7 100%);
        -webkit-background-clip: text;
        background-clip: text;
    }
    html[data-theme="light"] .page-loader-text { color: #475569; }
    @keyframes page-loader-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) {
        .page-loader-ring { animation-duration: 2.4s; }
    }
</style>
<script>
    (function () {
        // Di beranda: tampilkan layar transisi sebelum halaman sempat ter-render.
        if (location.pathname !== '/') return;
        var root = document.documentElement;
        var fromLink = false;
        try {
            fromLink = sessionStorage.getItem('pt-home') === '1';
            sessionStorage.removeItem('pt-home');
        } catch (e) {}
        var nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
        var fromHistory = !!(nav && nav.type === 'back_forward');
        if (fromLink || fromHistory) {
            root.classList.add('pt-loading');
            // Hanya kedatangan lewat klik link yang diarahkan ulang ke #section;
            // tombol Back dibiarkan memakai posisi scroll yang dipulihkan browser.
            window.__ptJumpToHash = fromLink;
        }
    })();
</script>
@else
<div class="page-loader" role="status" aria-live="polite" aria-label="Memuat halaman">
    <div class="page-loader-ring" aria-hidden="true"></div>
    <div class="page-loader-brand">AI Solution</div>
    <div class="page-loader-text">Memuat halaman&hellip;</div>
</div>
<script>
    (function () {
        var root = document.documentElement;
        var reduceMotion = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        var PT_MIN_MS = reduceMotion ? 0 : 900;  // lama minimal layar tampil di beranda
        var PT_MAX_MS = 6000;                    // batas aman jika event load tidak datang
        var PT_LEAVE_MS = reduceMotion ? 0 : 220; // waktu layar muncul sebelum pindah halaman

        // 1) Berangkat: klik link ke beranda dari halaman lain.
        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var link = e.target.closest ? e.target.closest('a[href]') : null;
            if (!link || link.hasAttribute('download')) return;
            if (link.target && link.target !== '_self') return;
            if (location.pathname === '/') return; // di beranda, link #section ditangani skrip beranda

            var url;
            try { url = new URL(link.href, location.href); } catch (err) { return; }
            if (url.origin !== location.origin || url.pathname !== '/') return;

            e.preventDefault();
            try { sessionStorage.setItem('pt-home', '1'); } catch (err) {}
            root.classList.add('pt-loading');
            setTimeout(function () { location.href = url.href; }, PT_LEAVE_MS);
        });

        // Halaman dipulihkan dari back/forward cache: jangan biarkan layar tertinggal.
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) root.classList.remove('pt-loading');
        });

        // 2) Tiba di beranda: tunggu halaman siap, posisikan ke #section, lalu pudarkan layar.
        if (location.pathname !== '/' || !root.classList.contains('pt-loading')) return;

        function jumpToHash() {
            if (!window.__ptJumpToHash || !location.hash) return;
            var id = decodeURIComponent(location.hash.slice(1));
            if (id === 'kontak') id = 'konsultasi';
            var target = document.getElementById(id);
            if (!target) return;
            var offset = parseInt(target.dataset.scrollOffset, 10);
            if (isNaN(offset)) offset = window.innerWidth <= 768 ? 72 : 84;
            var y = target.getBoundingClientRect().top + window.pageYOffset - offset;
            window.scrollTo({ top: Math.max(0, y), behavior: 'instant' });
        }

        var finished = false;
        function finish() {
            if (finished) return;
            finished = true;
            var wait = Math.max(0, PT_MIN_MS - performance.now());
            setTimeout(function () {
                jumpToHash();
                requestAnimationFrame(function () {
                    root.classList.remove('pt-loading');
                });
            }, wait);
        }

        if (document.readyState === 'complete') {
            finish();
        } else {
            window.addEventListener('load', finish, { once: true });
        }
        setTimeout(finish, PT_MAX_MS);
    })();
</script>
@endif
