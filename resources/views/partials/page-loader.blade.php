<style>
    @keyframes lacakShimmerSlide {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(350%); }
    }
    @keyframes lacakRingSpin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    @keyframes lacakFadeIn {
        0% { opacity: 0; transform: scale(0.97); }
        100% { opacity: 1; transform: scale(1); }
    }
    .lacak-loader-bar {
        animation: lacakShimmerSlide 1.05s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        background: linear-gradient(90deg, #0B2447 0%, #0084f4 55%, #19A7CE 100%);
    }
    .lacak-loader-ring {
        animation: lacakRingSpin 0.85s linear infinite;
    }
    .lacak-loader-card {
        animation: lacakFadeIn 150ms ease-out forwards;
    }
</style>

{{-- Slim top progress bar saat cold load --}}
<div id="lacak-top-bar" aria-hidden="false"
    class="fixed inset-x-0 top-0 z-[101] h-[3px] bg-slate-200/70 overflow-hidden pointer-events-none">
    <div class="lacak-loader-bar h-full w-1/3"></div>
</div>

{{-- Centered flat loader tanpa logo dan tanpa box-shadow --}}
<div id="lacak-page-loader" aria-hidden="true" style="display: none;"
    class="fixed inset-0 z-[100] bg-white/70 backdrop-blur-[2px] flex items-center justify-center p-4 pointer-events-none">
    <div class="lacak-loader-card w-full max-w-[220px] bg-white border border-slate-300 overflow-hidden">
        <div aria-hidden="true" class="grid grid-cols-6 h-1 w-full">
            <span class="bg-slate-300"></span>
            <span class="bg-[#0084f4]"></span>
            <span class="bg-pink-400"></span>
            <span class="bg-violet-400"></span>
            <span class="bg-[#16a34a]"></span>
            <span class="bg-amber-400"></span>
        </div>
        <div class="px-6 py-5 flex flex-col items-center text-center gap-3">
            <svg class="lacak-loader-ring h-8 w-8" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                <circle cx="18" cy="18" r="15" stroke="#e2e8f0" stroke-width="2.5"/>
                <path d="M18 3a15 15 0 0 1 15 15" stroke="#0084f4" stroke-width="2.75" stroke-linecap="square"/>
                <path d="M33 18a15 15 0 0 1-8 13.2" stroke="#19A7CE" stroke-width="2.75" stroke-linecap="square"/>
            </svg>
            <p data-loader-text class="text-xs font-bold text-[#0f172a]">Memuat...</p>
        </div>
        <div class="h-0.5 w-full bg-slate-100 overflow-hidden">
            <div class="lacak-loader-bar h-full w-1/3"></div>
        </div>
    </div>
</div>

<script>
    (function () {
        var topBar = document.getElementById('lacak-top-bar');
        var overlay = document.getElementById('lacak-page-loader');
        var slowTimer = null;
        var failsafeTimer = null;

        var hideInitial = function () {
            if (slowTimer) {
                clearTimeout(slowTimer);
                slowTimer = null;
            }
            if (failsafeTimer) {
                clearTimeout(failsafeTimer);
                failsafeTimer = null;
            }
            if (topBar) {
                topBar.style.display = 'none';
                topBar.setAttribute('aria-hidden', 'true');
            }
            if (overlay) {
                overlay.style.display = 'none';
                overlay.setAttribute('aria-hidden', 'true');
            }
        };

        if (document.readyState === 'interactive' || document.readyState === 'complete') {
            hideInitial();
        } else {
            slowTimer = setTimeout(function () {
                if (document.readyState === 'loading' && overlay) {
                    overlay.style.display = 'flex';
                    overlay.setAttribute('aria-hidden', 'false');
                }
            }, 400);
            failsafeTimer = setTimeout(hideInitial, 3500);
            document.addEventListener('DOMContentLoaded', hideInitial, { once: true });
            window.addEventListener('load', hideInitial, { once: true });
            window.addEventListener('pageshow', hideInitial);
        }
    })();
</script>
