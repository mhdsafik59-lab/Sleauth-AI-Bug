@extends('layouts.app')

@section('content')

<style>
    /* ─── TOKEN WARNA (sama kayak landing page) ─── */
    :root {
        --c-ink: #18181b; --c-canvas: #ffffff; --c-surface: #fafafa;
        --c-deep-green: #003c33; --c-pale-green: #edfce9;
        --c-coral: #ff7759;
        --c-error: #b30000; --c-error-soft: #fdecec;
        --c-warning: #92400e; --c-warning-soft: #fef3c7;
        --c-hairline: #e4e4e7; --c-muted: #6b6b76;
    }
    .dark {
        --c-ink: #f4f4f5; --c-canvas: #09090b; --c-surface: #121214;
        --c-deep-green: #0fcca0; --c-pale-green: rgba(15,204,160,0.10);
        --c-coral: #ff8f6e;
        --c-error: #ff6b6b; --c-error-soft: rgba(255,107,107,0.14);
        --c-warning: #fbbf24; --c-warning-soft: rgba(251,191,36,0.14);
        --c-hairline: #27272a; --c-muted: #9999a3;
    }
    body { background: var(--c-canvas); }

    /* ─── ANIMASI MASUK BERLAPIS ─── */
    .layer-in {
        animation: layerIn 0.5s cubic-bezier(0.16,1,0.3,1) forwards;
        opacity: 0; transform: translateY(14px);
    }
    @keyframes layerIn { to { opacity: 1; transform: translateY(0); } }

    @media (prefers-reduced-motion: reduce) {
        .layer-in, .hl-merah, .hl-kuning, .term-pop { animation: none !important; opacity: 1 !important; transform: none !important; }
    }

    /* ─── X-RAY HIGHLIGHT (muncul berurutan kayak scanner) ─── */
    .xray-teks { font-size: 0.95rem; line-height: 1.8; word-break: break-word; }
    .hl-merah, .hl-kuning {
        border-radius: 4px; padding: 0 4px; font-weight: 600; display: inline;
        opacity: 0; animation: markIn 0.3s ease forwards;
    }
    .hl-merah  { background: var(--c-error-soft);   color: var(--c-error);   border-bottom: 2px solid var(--c-error); }
    .hl-kuning { background: var(--c-warning-soft); color: var(--c-warning); border-bottom: 2px solid var(--c-warning); }
    @keyframes markIn { to { opacity: 1; } }

    /* ─── TERM BADGE POP ─── */
    .term-pop {
        opacity: 0; transform: scale(0.8);
        animation: termPop 0.3s ease forwards;
    }
    @keyframes termPop { to { opacity: 1; transform: scale(1); } }

    /* ─── TYPEWRITER KURSOR ─── */
    .caret {
        display: inline-block; width: 2px; height: .85em;
        background: var(--c-muted); margin-left: 2px; vertical-align: middle;
        animation: caretBlink 0.75s steps(1) infinite;
    }
    @keyframes caretBlink { 50% { opacity: 0; } }

    /* ─── DOT PULSE ─── */
    .dot-pulse { width: 8px; height: 8px; border-radius: 50%; animation: dotPulse 1.5s infinite; }
    @keyframes dotPulse { 0%,100% { opacity:1; transform:scale(1); } 50% { opacity:0.4; transform:scale(1.35); } }

    /* ─── AVATAR ─── */
    .ai-avatar   { background: var(--c-ink); }
    .user-avatar { background: var(--c-surface); border: 1px solid var(--c-hairline); }

    /* ─── CARD DASAR ─── */
    .result-card {
        background: var(--c-canvas);
        border: 1px solid var(--c-hairline);
        border-radius: 24px;
    }

    /* ─── INPUT ─── */
    .scroll-invisible::-webkit-scrollbar { display: none; }
    .scroll-invisible { -ms-overflow-style: none; scrollbar-width: none; }
    .prompt-box {
        background: var(--c-canvas);
        border: 1px solid var(--c-hairline);
        border-radius: 24px;
        transition: border-color .2s, box-shadow .2s;
    }
    .prompt-box:focus-within {
        border-color: var(--c-ink);
        box-shadow: 0 0 0 3px rgba(24,24,27,.07);
    }
    .dark .prompt-box:focus-within {
        box-shadow: 0 0 0 3px rgba(244,244,245,.06);
    }
    textarea { color: var(--c-ink); }
    textarea::placeholder { color: var(--c-muted); }
</style>

<div class="relative min-h-[calc(100vh-80px)] flex flex-col justify-between">

    <div class="w-full max-w-4xl mx-auto px-4 pt-8 pb-40 flex flex-col space-y-8">

        {{-- ── GREETING AWAL ── --}}
        <div id="welcome-section" class="flex items-start gap-4 layer-in">
            <div class="w-9 h-9 shrink-0 rounded-full ai-avatar flex items-center justify-center mt-1">
                <span class="material-symbols-outlined text-[20px]" style="color: var(--c-canvas);">smart_toy</span>
            </div>
            <div class="flex-1 max-w-[85%]">
                <p class="text-[15px] leading-relaxed" style="color: var(--c-ink);">
                    Halo! Saya siap membantu Anda menganalisis kebenaran sebuah informasi.<br>
                    Silakan ketik atau tempelkan teks pesan berantai, klaim mencurigakan, atau artikel berita di kotak input di bawah.
                </p>
            </div>
        </div>

        {{-- ── HASIL ANALISIS ── --}}
        <div id="result-section" class="hidden flex flex-col space-y-8">

            {{-- Bubble user --}}
            <div class="flex items-start gap-4 justify-end layer-in">
                <div class="result-card px-5 py-4 max-w-[85%] rounded-tr-md">
                    <p id="user-prompt-text" class="text-[15px] leading-relaxed whitespace-pre-wrap break-words" style="color: var(--c-ink);"></p>
                </div>
                <div class="w-9 h-9 shrink-0 rounded-full user-avatar flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" style="color: var(--c-muted);">person</span>
                </div>
            </div>

            {{-- Balasan AI --}}
            <div class="flex items-start gap-4 layer-in" style="animation-delay:.1s;">
                <div class="w-9 h-9 shrink-0 rounded-full ai-avatar flex items-center justify-center mt-1">
                    <span class="material-symbols-outlined text-[20px]" style="color: var(--c-canvas);">smart_toy</span>
                </div>

                <div class="flex-1 space-y-5 max-w-[100%] overflow-hidden">

                    {{-- LAPIS 0: SKOR UTAMA --}}
                    <div id="blok-skor" class="result-card p-5">
                        <div class="grid md:grid-cols-12 gap-6 items-center">
                            <div class="md:col-span-4 flex flex-col items-center">
                                <div class="relative w-36 h-36 flex justify-center items-center">
                                    <div id="score-glow" class="absolute inset-0 rounded-full blur-xl opacity-20 transition-colors duration-1000"></div>
                                    <svg viewBox="0 0 256 256" class="w-full h-full -rotate-90 relative z-10">
                                        <circle cx="128" cy="128" r="110" fill="none" stroke="currentColor" stroke-width="14" class="text-gray-100 dark:text-gray-800"/>
                                        <circle id="score-circle" cx="128" cy="128" r="110" fill="none" stroke="currentColor" stroke-width="14" stroke-linecap="round" stroke-dasharray="691" stroke-dashoffset="691" class="transition-all duration-1000"/>
                                    </svg>
                                    <div class="absolute flex flex-col items-center z-20">
                                        <span id="score-text" class="text-4xl font-extrabold flex items-center justify-center" style="color: var(--c-ink);">0%</span>
                                    </div>
                                </div>
                                <div class="mt-4 flex items-center gap-2">
                                    <div id="live-dot" class="dot-pulse" style="background: var(--c-muted);"></div>
                                    <span id="live-label" class="text-[11px] font-bold uppercase tracking-widest" style="color: var(--c-muted);">Memindai...</span>
                                </div>
                            </div>

                            <div class="md:col-span-8 space-y-4">
                                <div id="risk-badge" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border transition-all duration-500" style="border-color: var(--c-hairline); color: var(--c-muted);">
                                    <span id="risk-icon" class="material-symbols-outlined text-[16px]">pending</span>
                                    <span id="risk-text">MENGANALISIS...</span>
                                </div>
                                <h3 class="text-xl font-bold" style="color: var(--c-ink);">Kesimpulan AI</h3>
                                <div class="p-4 rounded-2xl border relative overflow-hidden" style="background: var(--c-surface); border-color: var(--c-hairline);">
                                    <div id="msg-accent" class="absolute left-0 top-0 bottom-0 w-1 transition-colors duration-500 rounded-l-full"></div>
                                    <div id="analysis-message" class="text-sm leading-relaxed pl-2" style="color: var(--c-ink);"></div>
                                </div>

                                {{-- Advanced metrics --}}
                                <div id="advanced-metrics-box" class="hidden mt-3 pt-3 border-t grid grid-cols-3 gap-2 text-xs" style="border-color: var(--c-hairline);">
                                    <div>
                                        <p class="mb-0.5" style="color: var(--c-muted);">Top Match</p>
                                        <p id="metric-match" class="font-mono font-bold" style="color: var(--c-ink);">-</p>
                                    </div>
                                    <div>
                                        <p class="mb-0.5" style="color: var(--c-muted);">Preprocessing</p>
                                        <p class="font-mono font-bold" style="color: var(--c-deep-green);">✓ Selesai</p>
                                    </div>
                                    <div>
                                        <p class="mb-0.5" style="color: var(--c-muted);">Dataset Match</p>
                                        <p id="metric-refs" class="font-mono font-bold text-primary">0</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- LAPIS 1: X-RAY SCANNER --}}
                    <div id="lapis-xray" class="hidden result-card overflow-hidden">
                        <div class="px-5 py-4 border-b flex items-center gap-3" style="background: var(--c-surface); border-color: var(--c-hairline);">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--c-error-soft);">
                                <span class="material-symbols-outlined text-[18px]" style="color: var(--c-error);">center_focus_strong</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold" style="color: var(--c-ink);">Lapis 1: X-Ray Scanner</h3>
                                <p class="text-[11px]" style="color: var(--c-muted);">Mendeteksi kata manipulatif berdasarkan bobot TF-IDF</p>
                            </div>
                        </div>
                        <div class="p-5">
                            <div id="xray-text" class="xray-teks mb-4" style="color: var(--c-ink);"></div>
                            <div class="pt-4 border-t" style="border-color: var(--c-hairline);">
                                <p class="text-[11px] font-bold uppercase tracking-wider mb-2" style="color: var(--c-muted);">Term Teridentifikasi (<span id="term-count">0</span>)</p>
                                <div id="term-badges" class="flex flex-wrap gap-2"></div>
                            </div>
                        </div>
                    </div>

                    {{-- LAPIS 2: KOMPARASI FAKTA --}}
                    <div id="lapis-komparasi" class="hidden">
                        <div class="flex items-center gap-3 mb-3 pl-1">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: rgba(24,99,220,.10);">
                                <span class="material-symbols-outlined text-[18px]" style="color: #1863dc;">compare_arrows</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold" style="color: var(--c-ink);">Lapis 2: Komparasi Fakta</h3>
                                <p class="text-[11px]" style="color: var(--c-muted);">Mencocokkan teks dengan arsip MAFINDO</p>
                            </div>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div class="rounded-2xl p-5 border" style="background: var(--c-error-soft); border-color: var(--c-error);">
                                <span class="text-[10px] font-bold uppercase tracking-wider mb-3 inline-block px-2 py-1 rounded-md" style="color: var(--c-error); background: rgba(0,0,0,.04);">Klaim Diinput</span>
                                <p id="komp-klaim" class="text-[13px] italic leading-relaxed line-clamp-6" style="color: var(--c-ink);"></p>
                            </div>
                            <div class="rounded-2xl p-5 border" style="background: var(--c-pale-green); border-color: var(--c-deep-green);">
                                <span class="text-[10px] font-bold uppercase tracking-wider mb-3 inline-block px-2 py-1 rounded-md" style="color: var(--c-deep-green); background: rgba(0,0,0,.04);">Fakta Aktual</span>
                                <p id="komp-label" class="text-[11px] font-bold mb-1" style="color: var(--c-deep-green);"></p>
                                <p id="komp-fakta" class="text-[13px] font-medium leading-relaxed mb-3 line-clamp-4" style="color: var(--c-ink);"></p>
                                <div class="flex items-center justify-between">
                                    <a id="komp-url" href="#" target="_blank" class="text-[11px] font-bold hover:underline flex items-center gap-1" style="color: var(--c-deep-green);">
                                        Baca Artikel <span class="material-symbols-outlined text-[12px]">open_in_new</span>
                                    </a>
                                    <span class="text-[11px] font-bold" style="color: var(--c-muted);">Skor: <span id="komp-skor" style="color: var(--c-deep-green);">-</span></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- LAPIS 3: KAPSUL BANTAHAN --}}
                    <div id="lapis-bantahan" class="hidden">
                        <div class="flex items-center gap-3 mb-3 pl-1">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--c-pale-green);">
                                <span class="material-symbols-outlined text-[18px]" style="color: var(--c-deep-green);">mark_chat_read</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold" style="color: var(--c-ink);">Lapis 3: Auto-Debunking</h3>
                                <p class="text-[11px]" style="color: var(--c-muted);">Pesan balasan otomatis siap salin</p>
                            </div>
                        </div>
                        <div class="rounded-3xl p-5 md:p-6 border" style="background: var(--c-pale-green); border-color: var(--c-deep-green);">
                            <pre id="bantahan-text" class="text-[14px] whitespace-pre-wrap leading-relaxed font-sans mb-4" style="color: var(--c-ink);"></pre>
                            <button id="copy-btn" onclick="salinBantahan()" class="flex items-center justify-center gap-2 w-full md:w-auto px-5 py-2.5 text-sm font-semibold rounded-xl border transition-all active:scale-95" style="background: var(--c-canvas); border-color: var(--c-hairline); color: var(--c-ink);">
                                <span id="copy-icon" class="material-symbols-outlined text-[18px]">content_copy</span>
                                <span id="copy-label">Salin Pesan Bantahan</span>
                            </button>
                        </div>
                    </div>

                    {{-- REFERENSI --}}
                    <div id="lapis-referensi" class="hidden result-card overflow-hidden">
                        <button onclick="toggleRef()" class="w-full px-5 py-4 flex items-center justify-between transition-colors hover:opacity-80">
                            <span class="text-[12px] font-bold flex items-center gap-2" style="color: var(--c-ink);">
                                <span class="material-symbols-outlined text-[16px]">library_books</span>
                                Lihat 5 Artikel Referensi Teratas
                            </span>
                            <span id="ref-chevron" class="material-symbols-outlined text-[18px] transition-transform duration-300" style="color: var(--c-muted);">expand_more</span>
                        </button>
                        <div id="ref-body" class="hidden px-5 pb-4">
                            <div id="referensi-list" class="space-y-2 mt-2"></div>
                        </div>
                    </div>

                    {{-- ERROR --}}
                    <div id="error-card" class="hidden rounded-2xl p-5 border" style="background: var(--c-error-soft); border-color: var(--c-error);">
                        <div class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-[20px] mt-0.5 shrink-0" style="color: var(--c-error);">error</span>
                            <div>
                                <p class="text-sm font-semibold" style="color: var(--c-error);">Terjadi Kesalahan Server</p>
                                <p id="error-message" class="text-xs mt-1" style="color: var(--c-error);"></p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- ── STICKY INPUT BAR ── --}}
    <div class="fixed bottom-0 left-0 w-full z-40 px-4 pt-10 pb-6" style="background: linear-gradient(to top, var(--c-canvas) 70%, transparent);">
        <div class="max-w-3xl mx-auto">
            <div id="input-wrapper" class="prompt-box p-2">
                <textarea id="verify-input" rows="2"
                    class="w-full bg-transparent border-none focus:ring-0 text-[15px] resize-none px-3 py-2 scroll-invisible"
                    placeholder="Ketik atau tempel teks hoaks di sini untuk dianalisis..."></textarea>
                <div class="flex items-center justify-between px-3 pt-2 pb-1">
                    <div class="flex items-center gap-3">
                        <span id="char-count" class="text-[11px] font-medium transition-colors" style="color: var(--c-muted);">0 Karakter</span>
                        <p id="input-error" class="hidden text-[11px] font-medium flex items-center gap-1" style="color: var(--c-error);">
                            <span class="material-symbols-outlined text-[13px]">error</span>
                            Minimal 20 karakter.
                        </p>
                    </div>
                    <button id="analyze-btn" onclick="handleAnalyze()"
                        class="w-10 h-10 rounded-full flex items-center justify-center transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        style="background: var(--c-ink); color: var(--c-canvas);">
                        <span id="btn-icon" class="material-symbols-outlined text-[18px]">arrow_upward</span>
                    </button>
                </div>
            </div>
            <p class="text-center text-[10px] mt-3" style="color: var(--c-muted);">Sleauth AI dapat membuat kesalahan. Selalu periksa kembali fakta melalui sumber berita resmi.</p>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    const ANALYZE_URL = '{{ route("analyze") }}';
    const CSRF_TOKEN  = document.querySelector('meta[name="csrf-token"]').content;
    const inputEl     = document.getElementById('verify-input');
    const charCountEl = document.getElementById('char-count');

    function cv(n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); }

    // ─── Re-trigger animasi layer-in ───
    function revealEl(id, delay = 0) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.remove('layer-in');
        void el.offsetWidth;
        setTimeout(() => el.classList.add('layer-in'), delay);
    }

    // ─── Textarea auto-resize & counter ───
    inputEl.addEventListener('input', function () {
        const len = this.value.length;
        charCountEl.textContent = `${len} Karakter`;
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 150) + 'px';
        charCountEl.style.color = len >= 20 ? cv('--c-deep-green') : cv('--c-muted');
        if (len >= 20) document.getElementById('input-error').classList.add('hidden');
    });
    inputEl.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); handleAnalyze(); }
    });

    // ─── Label loading bergilir ───
    const SCAN_LABELS = ['Memindai...', 'Membangun vektor...', 'Mencocokkan data...', 'Menyusun laporan...'];
    let scanIdx = 0, scanTimer = null;
    function startScanLabels() {
        const el = document.getElementById('live-label');
        scanIdx = 0; el.textContent = SCAN_LABELS[0];
        clearInterval(scanTimer);
        scanTimer = setInterval(() => {
            scanIdx = (scanIdx + 1) % SCAN_LABELS.length;
            el.style.opacity = 0;
            setTimeout(() => { el.textContent = SCAN_LABELS[scanIdx]; el.style.opacity = 1; }, 160);
        }, 1000);
    }
    function stopScanLabels() { clearInterval(scanTimer); }

    // ─── Typewriter kesimpulan ───
    let typeTimer = null;
    function typeKesimpulan(teks) {
        clearInterval(typeTimer);
        const el    = document.getElementById('analysis-message');
        const words = (teks || '').split(' ');
        let i = 0;
        el.innerHTML = '<span id="type-body"></span><span class="caret"></span>';
        const body = document.getElementById('type-body');
        typeTimer = setInterval(() => {
            i++;
            body.textContent = words.slice(0, i).join(' ');
            if (i >= words.length) {
                clearInterval(typeTimer);
                // hapus kursor setelah selesai
                const caret = el.querySelector('.caret');
                if (caret) setTimeout(() => caret.remove(), 600);
                // prepend label bold
                el.innerHTML = `<strong>Hasil Analisis:</strong> ${esc(teks)}`;
            }
        }, 40);
    }

    // ─── MAIN handleAnalyze ───
    async function handleAnalyze() {
        const text  = inputEl.value.trim();
        const errEl = document.getElementById('input-error');

        if (text.length < 20) {
            errEl.classList.remove('hidden');
            inputEl.focus();
            const w = document.getElementById('input-wrapper');
            w.style.transform = 'translateX(5px)';
            setTimeout(() => w.style.transform = 'translateX(-5px)', 100);
            setTimeout(() => w.style.transform = 'translateX(0)', 200);
            return;
        }

        errEl.classList.add('hidden');
        sembunyikanError();
        setLoading(true);

        inputEl.value = '';
        inputEl.dispatchEvent(new Event('input'));
        inputEl.blur();

        document.getElementById('welcome-section').classList.add('hidden');
        const resultSection = document.getElementById('result-section');
        resultSection.classList.remove('hidden');
        document.getElementById('user-prompt-text').textContent = text;
        window.scrollTo({ top: 0, behavior: 'smooth' });

        ['lapis-xray','lapis-komparasi','lapis-bantahan','lapis-referensi'].forEach(id => {
            document.getElementById(id)?.classList.add('hidden');
        });

        // ─── Reset skor & shimmer skeleton ───
        document.getElementById('score-circle').style.strokeDashoffset = 691;
        document.getElementById('score-circle').style.color = cv('--c-muted');
        document.getElementById('score-glow').style.backgroundColor = 'transparent';
        document.getElementById('msg-accent').style.backgroundColor = 'transparent';
        document.getElementById('score-text').innerHTML = `<span class="material-symbols-outlined animate-spin text-[32px]" style="color:${cv('--c-muted')}">autorenew</span>`;

        const badge = document.getElementById('risk-badge');
        badge.style.borderColor = cv('--c-hairline');
        badge.style.color       = cv('--c-muted');
        badge.style.background  = 'transparent';
        document.getElementById('risk-icon').textContent = 'pending';
        document.getElementById('risk-text').textContent = 'MENGANALISIS...';

        startScanLabels();

        document.getElementById('analysis-message').innerHTML = `
            <div class="animate-pulse flex flex-col space-y-3 py-1 w-full">
                <div class="h-3 rounded-full w-3/4" style="background:${cv('--c-hairline')}"></div>
                <div class="h-3 rounded-full w-full"  style="background:${cv('--c-hairline')}"></div>
                <div class="h-3 rounded-full w-5/6"   style="background:${cv('--c-hairline')}"></div>
            </div>`;

        try {
            const res  = await fetch(ANALYZE_URL, {
                method: 'POST',
                headers: { 'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF_TOKEN },
                body: JSON.stringify({ teks_input: text }),
            });
            const data = await res.json();

            if (!data.success) {
                stopScanLabels();
                tampilkanError(data.message ?? 'Terjadi kesalahan pada server.');
                setLoading(false);
                return;
            }

            setTimeout(() => {
                stopScanLabels();
                renderHasil(data, text);
                setLoading(false);
            }, 800);

        } catch (err) {
            console.error(err);
            stopScanLabels();
            tampilkanError('Tidak dapat terhubung ke server. Pastikan API Python sudah berjalan.');
            setLoading(false);
        }
    }

    // ─── RENDER HASIL ───
    function renderHasil(data, inputText) {
        const isHoax   = data.status === 'TERDETEKSI HOAKS';
        const skor     = parseFloat(data.kemiripan_tertinggi) || 0;
        const warna    = isHoax ? cv('--c-error') : cv('--c-deep-green');
        const ref      = data.referensi ?? [];

        // warna ring & glow
        document.getElementById('score-circle').style.color         = warna;
        document.getElementById('score-glow').style.backgroundColor = warna;
        document.getElementById('msg-accent').style.backgroundColor = warna;

        // live dot & label
        document.getElementById('live-dot').style.backgroundColor = warna;
        const liveLabel = document.getElementById('live-label');
        liveLabel.textContent = isHoax ? 'HOAKS TERDETEKSI' : 'AMAN';
        liveLabel.style.color = warna;
        liveLabel.style.opacity = 1;

        // badge
        const badge = document.getElementById('risk-badge');
        badge.style.background  = isHoax ? cv('--c-error-soft') : cv('--c-pale-green');
        badge.style.borderColor = warna;
        badge.style.color       = warna;
        document.getElementById('risk-icon').textContent = isHoax ? 'warning' : 'verified_user';
        document.getElementById('risk-text').textContent = isHoax ? 'TERDETEKSI HOAKS' : 'INFORMASI AMAN';

        // advanced metrics
        const showMetrics = localStorage.getItem('sleauth-toggle-metrics') === '1';
        if (showMetrics) {
            document.getElementById('advanced-metrics-box').classList.remove('hidden');
            document.getElementById('metric-match').textContent = ref.length > 0 ? ref[0].kemiripan.toFixed(2)+'%' : '-';
            document.getElementById('metric-refs').textContent  = ref.length;
        } else {
            document.getElementById('advanced-metrics-box').classList.add('hidden');
        }

        // animasi angka skor
        document.getElementById('score-text').textContent              = '0%';
        document.getElementById('score-circle').style.strokeDashoffset = 691;
        setTimeout(() => {
            document.getElementById('score-circle').style.strokeDashoffset = 691 - (691 * skor / 100);
            let cur = 0, inc = skor / 50;
            const t = setInterval(() => {
                cur = Math.min(cur + inc, skor);
                document.getElementById('score-text').textContent = Math.round(cur) + '%';
                if (cur >= skor) {
                    clearInterval(t);
                    document.getElementById('score-text').style.color = warna;
                }
            }, 20);
        }, 100);

        // typewriter kesimpulan
        setTimeout(() => typeKesimpulan(data.keterangan ?? ''), 200);

        // ── LAPIS 1: X-RAY (stagger 500ms) ──
        const termList = data.term_manipulatif ?? [];
        if (termList.length > 0) {
            setTimeout(() => {
                revealEl('lapis-xray');
                document.getElementById('xray-text').innerHTML = buatHighlight(inputText, termList);
                document.getElementById('term-count').textContent = termList.length;

                const badgesEl = document.getElementById('term-badges');
                badgesEl.innerHTML = '';
                termList.forEach((kata, idx) => {
                    const b = document.createElement('span');
                    const isTop = idx < 2;
                    b.className = 'term-pop inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border';
                    b.style.background  = isTop ? cv('--c-error-soft')   : cv('--c-warning-soft');
                    b.style.color       = isTop ? cv('--c-error')         : cv('--c-warning');
                    b.style.borderColor = isTop ? cv('--c-error')         : cv('--c-warning');
                    b.style.animationDelay = (idx * 75) + 'ms';
                    b.innerHTML = `<span class="material-symbols-outlined text-[11px]">${isTop ? 'crisis_alert' : 'label'}</span>${esc(kata)}`;
                    badgesEl.appendChild(b);
                });
            }, 500);
        }

        // ── LAPIS 2: KOMPARASI (stagger 1100ms) ──
        if (ref.length > 0 && isHoax) {
            setTimeout(() => {
                revealEl('lapis-komparasi');
                const topRef = ref[0];
                const klaim  = inputText.length > 250 ? inputText.substring(0, 250) + '...' : inputText;
                const lm     = topRef.judul.match(/^\[(.*?)\]/);
                document.getElementById('komp-klaim').textContent = klaim;
                document.getElementById('komp-label').textContent = lm ? `[${lm[1]}]` : 'FAKTA';
                document.getElementById('komp-fakta').textContent = topRef.judul.replace(/^\[.*?\]\s*/, '').trim();
                document.getElementById('komp-url').href          = topRef.url || '#';
                document.getElementById('komp-skor').textContent  = topRef.kemiripan.toFixed(1) + '%';
            }, 1100);
        }

        // ── LAPIS 3: BANTAHAN (stagger 1700ms) ──
        const pesan = data.pesan_bantahan ?? '';
        if (pesan && isHoax) {
            setTimeout(() => {
                revealEl('lapis-bantahan');
                document.getElementById('bantahan-text').textContent = pesan;
            }, 1700);
        }

        // ── REFERENSI (stagger 2200ms) ──
        if (ref.length > 0) {
            setTimeout(() => {
                revealEl('lapis-referensi');
                const listEl = document.getElementById('referensi-list');
                listEl.innerHTML = '';
                ref.forEach(r => {
                    const item = document.createElement('div');
                    item.className = 'p-3 rounded-xl border transition-colors';
                    item.style.background  = 'var(--c-surface)';
                    item.style.borderColor = 'var(--c-hairline)';
                    const high = r.kemiripan >= 40;
                    item.innerHTML = `
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-[13px] font-medium line-clamp-2" style="color:var(--c-ink)">${esc(r.judul)}</p>
                                <a href="${esc(r.url)}" target="_blank" rel="noopener noreferrer"
                                   class="text-[11px] hover:underline truncate block mt-1 text-primary">${esc(r.url)}</a>
                            </div>
                            <span class="shrink-0 text-[11px] font-bold px-2 py-1 rounded-md border" style="${high ? `background:${cv('--c-error-soft')};color:${cv('--c-error')};border-color:${cv('--c-error')}` : `background:transparent;color:${cv('--c-muted')};border-color:${cv('--c-hairline')}`}">${r.kemiripan.toFixed(1)}%</span>
                        </div>`;
                    listEl.appendChild(item);
                });
            }, 2200);
        }

        // ── SIMPAN RIWAYAT ──
        if (localStorage.getItem('sleauth-toggle-history') !== '0') {
            const now   = new Date();
            const words = inputText.trim().split(/\s+/);
            const snip  = words.slice(0, 6).join(' ') + (words.length > 6 ? '...' : '');
            const rec   = { id: Date.now(), title_id: 'Cek: ' + snip, date: now.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'}), time: now.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'}), status: isHoax ? 'hoax' : 'safe', score: skor };
            let hist = JSON.parse(localStorage.getItem('sleauth-history') || '[]');
            hist.unshift(rec); if (hist.length > 30) hist.pop();
            localStorage.setItem('sleauth-history', JSON.stringify(hist));
        }
    }

    // ─── HIGHLIGHT X-RAY ───
    function buatHighlight(teks, termList) {
        if (!termList?.length) return esc(teks);
        let html = esc(teks);
        [...termList].sort((a, b) => b.length - a.length).forEach((kata, idx) => {
            if (!kata || kata.length < 2) return;
            const kls  = idx < 2 ? 'hl-merah' : 'hl-kuning';
            const ek   = kata.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const rx   = new RegExp(`(?<![\\w])${ek}(?![\\w])`, 'gi');
            html = html.replace(rx, m => `<mark class="${kls}">${m}</mark>`);
        });
        let ord = 0;
        html = html.replace(/<mark class="(hl-\w+)">/g, (m, cls) => {
            return `<mark class="${cls}" style="animation-delay:${(ord++) * 120}ms">`;
        });
        return html;
    }

    // ─── COPY ───
    async function salinBantahan() {
        const teks = document.getElementById('bantahan-text').textContent;
        try { await navigator.clipboard.writeText(teks); }
        catch { const t=document.createElement('textarea');t.value=teks;document.body.appendChild(t);t.select();document.execCommand('copy');document.body.removeChild(t); }
        const icon  = document.getElementById('copy-icon');
        const label = document.getElementById('copy-label');
        const btn   = document.getElementById('copy-btn');
        icon.textContent = 'check_circle'; label.textContent = 'Tersalin!';
        btn.style.borderColor = cv('--c-deep-green'); btn.style.color = cv('--c-deep-green');
        setTimeout(() => { icon.textContent='content_copy'; label.textContent='Salin Pesan Bantahan'; btn.style.borderColor=''; btn.style.color=''; }, 2000);
    }

    function toggleRef() {
        const body    = document.getElementById('ref-body');
        const chevron = document.getElementById('ref-chevron');
        const open    = !body.classList.contains('hidden');
        body.classList.toggle('hidden', open);
        chevron.style.transform = open ? '' : 'rotate(180deg)';
    }

    function setLoading(on) {
        const btn = document.getElementById('analyze-btn');
        const ic  = document.getElementById('btn-icon');
        btn.disabled = on;
        ic.textContent = on ? 'stop_circle' : 'arrow_upward';
        if (on) ic.classList.add('animate-pulse'); else ic.classList.remove('animate-pulse');
    }

    function tampilkanError(msg) {
        document.getElementById('error-message').textContent = msg;
        document.getElementById('error-card').classList.remove('hidden');
        document.getElementById('result-section').classList.remove('hidden');
    }
    function sembunyikanError() { document.getElementById('error-card').classList.add('hidden'); }

    function esc(s) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(s ?? '')); return d.innerHTML;
    }
</script>
@endsection