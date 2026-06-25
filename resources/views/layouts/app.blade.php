<!DOCTYPE html>
<html lang="id" class="scroll-smooth" style="font-size: 16px;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sleauth — AI Verification</title>

    <script>
        if (localStorage.getItem('sleauth-theme') === 'dark' || (!('sleauth-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        const savedFontSize = localStorage.getItem('sleauth-font');
        if (savedFontSize) document.documentElement.style.fontSize = savedFontSize;
        
        if (localStorage.getItem('sleauth-toggle-motion') === '1') {
            document.documentElement.classList.add('reduce-motion');
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'primary':        '#4f46e5',
                        'primary-hover':  '#4338ca',
                        'surface-light':  '#ffffff', /* Diubah ke putih murni */
                        'surface-dark':   '#111117',
                        'modal-light':    '#ffffff',
                        'modal-dark':     '#1c1c24',
                        'outline-light':  '#e5e7eb',
                        'outline-dark':   '#2e2e38',
                    },
                    fontFamily: {
                        'display': ['Plus Jakarta Sans', 'sans-serif'],
                        'body':    ['Inter', 'sans-serif'],
                    }
                }
            }
        };
    </script>

    <style>
        /* ── BASE & THEME ── */
        body {
            background-color: #ffffff; /* Latar belakang abu-abu dihilangkan, sekarang putih murni */
            color: #171717;
            font-family: 'Inter', sans-serif;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .dark body {
            background-color: #111117;
            color: #e8e8f0;
        }

        /* Ambient Glow Background */
        body::before {
            content: '';
            position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background:
                radial-gradient(ellipse 80% 40% at 50% -10%, rgba(79,70,229,.05) 0%, transparent 70%),
                radial-gradient(ellipse 50% 30% at 85% 80%,  rgba(79,70,229,.03) 0%, transparent 60%);
        }
        .dark body::before {
            background:
                radial-gradient(ellipse 80% 40% at 50% -10%, rgba(99,90,255,.10) 0%, transparent 70%),
                radial-gradient(ellipse 50% 30% at 85% 80%,  rgba(79,70,229,.05) 0%, transparent 60%);
        }

        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }

        /* ── NAVIGATION GLASSMORPHISM ── */
        .glass-nav {
            background: rgba(255,255,255,0.72);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(0,0,0,0.06);
            transition: all 0.3s ease;
        }
        .dark class-nav, .dark .glass-nav {
            background: rgba(22,22,32,0.80);
            border: 1px solid rgba(255,255,255,0.07);
        }
        .glass-nav.scrolled {
            background: rgba(255,255,255,0.88);
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
        }
        .dark .glass-nav.scrolled {
            background: rgba(22,22,32,0.93);
            box-shadow: 0 4px 24px rgba(0,0,0,0.35);
        }

        /* ── NAV LINK ACTIVE STATE ── */
        .nav-link { position: relative; }
        .nav-link.active {
            color: #111117 !important;
            font-weight: 600;
        }
        .dark .nav-link.active { color: #f4f4f5 !important; }
        .nav-link.active::after {
            content: '';
            position: absolute; bottom: -2px; left: 50%; transform: translateX(-50%);
            width: 4px; height: 4px; border-radius: 50%;
            background: #4f46e5;
        }

        /* ── MODALS & INTERFACES ── */
        .modal-glass {
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.07);
        }
        .dark .modal-glass {
            background: #1c1c24;
            border: 1px solid rgba(255,255,255,0.08);
        }

        .dark textarea, .dark input {
            background-color: #111117 !important;
            color: #e8e8f0 !important;
            border-color: #2e2e38 !important;
        }
        .dark textarea:focus, .dark input:focus {
            border-color: #4f46e5 !important;
            box-shadow: 0 0 0 4px rgba(79,70,229,0.15) !important;
        }

        /* Tab Transition Effect */
        .tab-content { animation: tabFade .22s ease both; }
        @keyframes tabFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        /* ── SEGMENTED CONTROLS ── */
        .segmented-control {
            display: flex; background: #f1f1f4; padding: 4px; border-radius: 12px;
        }
        .dark class-segmented, .dark .segmented-control { background: #2a2a34; }
        .segment-btn {
            flex: 1; padding: 8px 12px; text-align: center;
            font-size: .875rem; font-weight: 500; border-radius: 8px;
            color: #71717a; transition: all .2s;
        }
        .dark .segment-btn { color: #9999a8; }
        .segment-btn.active {
            background: #ffffff; color: #09090b;
            box-shadow: 0 1px 4px rgba(0,0,0,0.10);
        }
        .dark .segment-btn.active { background: #3a3a48; color: #f4f4f5; }

        /* ── TOGGLE SWITCHES ── */
        .toggle-switch {
            width: 44px; height: 24px; background-color: #d1d1db;
            border-radius: 9999px; position: relative; cursor: pointer;
            transition: background-color 0.25s ease;
        }
        .dark .toggle-switch { background-color: #3a3a48; }
        .toggle-switch.active { background-color: #4f46e5; }
        .toggle-switch::after {
            content: ''; position: absolute; top: 2px; left: 2px;
            width: 20px; height: 20px; background: white; border-radius: 50%;
            transition: transform 0.25s cubic-bezier(0.4,0,0.2,1);
            box-shadow: 0 1px 3px rgba(0,0,0,.15);
        }
        .toggle-switch.active::after { transform: translateX(20px); }

        /* ── GLOBAL REDUCE MOTION STRATEGY ── */
        .reduce-motion, .reduce-motion * {
            transition-duration: 0s !important;
            animation-duration: 0s !important;
        }
    </style>
</head>

<body class="min-h-screen antialiased flex flex-col items-center">

    {{-- ── GLOBAL NAVIGATION BAR ── --}}
    <nav id="main-nav" class="fixed top-5 z-40 glass-nav rounded-full px-2 py-2 flex items-center justify-between gap-6 w-[95%] max-w-[800px] shadow-[0_4px_20px_rgba(0,0,0,0.05)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.25)]">
        <a href="{{ route('home') }}" class="flex items-center gap-2 pl-3 group outline-none">
            <svg class="w-6 h-6 text-primary group-hover:scale-110 transition-transform duration-200" viewBox="0 0 24 24" fill="currentColor">
                <path d="M13 2L3 14H10L8 22L18 10H11L13 2Z"/>
            </svg>
            <span class="font-display text-lg font-bold tracking-tight text-gray-900 dark:text-white">Sleauth</span>
        </a>

        <div class="hidden md:flex items-center gap-1">
            <a href="{{ route('home') }}" class="nav-link px-4 py-2 rounded-full text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/6 transition-all {{ request()->routeIs('home') ? 'active' : '' }}">Verifikasi</a>
            <a href="{{ route('latest-hoax') }}" class="nav-link px-4 py-2 rounded-full text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/6 transition-all {{ request()->routeIs('latest-hoax') ? 'active' : '' }}">Database</a>
            <a href="{{ route('my-history') }}" class="nav-link px-4 py-2 rounded-full text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/6 transition-all {{ request()->routeIs('my-history') ? 'active' : '' }}">Riwayat</a>
        </div>

        <button onclick="openSettings()" class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-black/6 dark:hover:bg-white/8 text-gray-600 dark:text-gray-300 transition-all active:scale-90 outline-none mr-1">
            <span class="material-symbols-outlined text-[20px]">tune</span>
        </button>
    </nav>

    {{-- ── MAIN APP CONTENT CONTAINER ── --}}
    <main class="flex-grow pt-32 pb-20 w-full max-w-[1000px] px-6">
        @yield('content')
    </main>

    {{-- ── APP FOOTER ── --}}
    <footer class="w-full mt-auto z-30 relative border-t border-black/5 dark:border-white/5 bg-white/60 dark:bg-[#111117]/70 backdrop-blur-md">
        <div class="max-w-[1000px] mx-auto px-6 py-6 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 opacity-70 hover:opacity-100 transition-opacity">
                <svg class="w-5 h-5 text-primary" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M13 2L3 14H10L8 22L18 10H11L13 2Z"/>
                </svg>
                <span class="font-display font-bold text-gray-900 dark:text-white tracking-tight">Sleauth</span>
            </div>
            <div class="text-center md:text-right">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">&copy; {{ date('Y') }} Sleauth AI Engine.</p>
                <p class="text-xs text-gray-400 dark:text-gray-600 mt-0.5">Tugas Akhir · Politeknik Negeri Bengkalis</p>
            </div>
        </div>
    </footer>

    {{-- ── MODAL SETTINGS (PENGATURAN) ── --}}
    <div id="settings-modal" class="fixed inset-0 z-50 invisible pointer-events-none flex items-center justify-center p-4 transition-all duration-300" aria-modal="true">
        <div class="backdrop-el fixed inset-0 bg-black/20 dark:bg-black/50 backdrop-blur-sm opacity-0 transition-opacity duration-300" onclick="closeSettings()"></div>

        <div class="modal-panel modal-glass w-full max-w-4xl rounded-2xl shadow-2xl opacity-0 scale-95 translate-y-4 transition-all duration-300 pointer-events-auto overflow-hidden flex flex-col md:flex-row h-[85vh] md:h-[550px] relative z-10 bg-white dark:bg-[#1c1c24]">

            {{-- Sidebar Menu Tabs --}}
            <div class="w-full md:w-1/3 p-4 flex flex-row md:flex-col gap-1 overflow-x-auto md:overflow-y-auto shrink-0 whitespace-nowrap md:whitespace-normal bg-transparent">
                <div class="hidden md:flex px-3 mb-6 mt-2 justify-between items-center w-full">
                    <h3 class="font-display font-bold text-lg text-gray-900 dark:text-white">Pengaturan</h3>
                </div>

                <button onclick="switchTab('appearance')" id="tab-appearance" class="settings-tab flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-all bg-gray-100/60 dark:bg-white/8 text-gray-900 dark:text-white active">
                    <span class="material-symbols-outlined text-[18px]">palette</span> Tampilan
                </button>
                <button onclick="switchTab('engine')" id="tab-engine" class="settings-tab flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-all text-gray-500 dark:text-gray-400 hover:bg-black/5 dark:hover:bg-white/5">
                    <span class="material-symbols-outlined text-[18px]">memory</span> Analisis AI
                </button>
                <button onclick="switchTab('privacy')" id="tab-privacy" class="settings-tab flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-all text-gray-500 dark:text-gray-400 hover:bg-black/5 dark:hover:bg-white/5">
                    <span class="material-symbols-outlined text-[18px]">shield_lock</span> Privasi & Data
                </button>
            </div>

            {{-- Content Area --}}
            <div class="w-full md:w-2/3 p-6 pt-10 md:p-8 md:pt-14 overflow-y-auto relative bg-transparent">
                <button onclick="closeSettings()" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-all z-50">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>

                {{-- Tab: Tampilan --}}
                <div id="content-appearance" class="tab-content block space-y-6">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Mode Tema</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <button onclick="setTheme('light')" id="card-light" class="border-2 border-primary bg-gray-50 dark:bg-[#26262e] rounded-xl p-4 text-left transition-all relative overflow-hidden">
                                <div class="w-full h-16 bg-white rounded-lg border border-gray-200 mb-3 p-2 flex flex-col gap-1.5">
                                    <div class="w-1/2 h-2 bg-gray-200 rounded-full"></div>
                                    <div class="w-3/4 h-2 bg-gray-100 rounded-full"></div>
                                </div>
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-200">Mode Terang</span>
                                <span id="check-light" class="material-symbols-outlined text-primary absolute bottom-4 right-4 text-[18px]">check_circle</span>
                            </button>
                            <button onclick="setTheme('dark')" id="card-dark" class="border-2 border-transparent bg-gray-50 dark:bg-[#111117] rounded-xl p-4 text-left transition-all relative overflow-hidden opacity-80 hover:opacity-100">
                                <div class="w-full h-16 bg-[#1c1c24] rounded-lg border border-gray-300 dark:border-[#2e2e38] mb-3 p-2 flex flex-col gap-1.5">
                                    <div class="w-1/2 h-2 bg-gray-400 dark:bg-[#2e2e38] rounded-full"></div>
                                    <div class="w-3/4 h-2 bg-gray-300 dark:bg-[#26262e] rounded-full"></div>
                                </div>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">Mode Gelap</span>
                                <span id="check-dark" class="material-symbols-outlined text-primary absolute bottom-4 right-4 text-[18px] hidden">check_circle</span>
                            </button>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Ukuran Teks (Aksesibilitas)</h4>
                        <div class="segmented-control">
                            <button onclick="setFont('14px')" id="font-14" class="segment-btn font-text">Kecil</button>
                            <button onclick="setFont('16px')" id="font-16" class="segment-btn font-text active">Normal</button>
                            <button onclick="setFont('18px')" id="font-18" class="segment-btn font-text">Besar</button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-4 border-t border-gray-100 dark:border-gray-800">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white">Kurangi Animasi</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Matikan efek transisi untuk performa lebih ringan.</p>
                        </div>
                        <div id="toggle-motion" class="toggle-switch" onclick="toggleSetting('motion')"></div>
                    </div>
                </div>

                {{-- Tab: Analisis AI --}}
                <div id="content-engine" class="tab-content hidden space-y-6">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Tingkat Sensitivitas AI</h4>
                        <div class="segmented-control">
                            <button onclick="setStrictness('low')"      id="strict-low"      class="segment-btn">Rendah</button>
                            <button onclick="setStrictness('standard')" id="strict-standard" class="segment-btn active">Standar</button>
                            <button onclick="setStrictness('high')"     id="strict-high"     class="segment-btn">Ketat</button>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Menentukan seberapa ketat AI mencocokkan teks dengan database hoaks. Standar direkomendasikan.</p>
                    </div>
                    <div class="flex items-center justify-between pt-4 border-t border-gray-100 dark:border-gray-800">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white">Metrik Lanjutan</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tampilkan detail teknis perhitungan Cosine Similarity pada hasil analisis.</p>
                        </div>
                        <div id="toggle-metrics" class="toggle-switch" onclick="toggleSetting('metrics')"></div>
                    </div>
                </div>

                {{-- Tab: Privasi --}}
                <div id="content-privacy" class="tab-content hidden space-y-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white">Simpan Riwayat Lokal</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Simpan aktivitas pemindaian di perangkat. Data tidak terkirim ke server luar.</p>
                        </div>
                        <div id="toggle-history" class="toggle-switch active" onclick="toggleSetting('history')"></div>
                    </div>
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-1">Hapus Data Apllikasi</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Bersihkan riwayat pemindaian serta pengaturan personal dari browser Anda secara permanen.</p>
                        <button onclick="triggerClearHistory()" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400">
                            Hapus Seluruh Riwayat
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── GLOBAL ALERT & POPUP MODAL ── --}}
    <div id="global-modal" class="fixed inset-0 z-50 invisible pointer-events-none flex items-center justify-center p-4 transition-all duration-300" aria-modal="true">
        <div class="backdrop-el fixed inset-0 bg-black/35 dark:bg-black/60 backdrop-blur-sm opacity-0 transition-opacity duration-300" onclick="closeModal()"></div>
        <div id="modal-panel" class="modal-panel modal-glass w-full max-w-2xl rounded-2xl shadow-2xl opacity-0 scale-95 translate-y-4 transition-all duration-300 pointer-events-auto flex flex-col max-h-[85vh] relative z-10">
            <div class="flex justify-between items-start p-6 border-b border-outline-light dark:border-outline-dark">
                <h2 id="modal-title-el" class="font-display font-bold text-xl text-gray-900 dark:text-white leading-snug"></h2>
                <button onclick="closeModal()" class="w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-all ml-4 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            <div id="modal-body-el" class="p-6 overflow-y-auto text-gray-600 dark:text-gray-300 text-sm leading-relaxed"></div>
        </div>
    </div>

    @yield('scripts')

    <script>
        // ── SCROLL DETECTOR FOR NAV BACKGROUND ──
        const nav = document.getElementById('main-nav');
        window.addEventListener('scroll', () => {
            if(nav) nav.classList.toggle('scrolled', window.scrollY > 20);
        }, { passive: true });

        // ── TAB SWITCHER LOGIC ──
        function switchTab(tabId) {
            document.querySelectorAll('.settings-tab').forEach(btn => {
                btn.classList.remove('bg-gray-100/60', 'dark:bg-white/8', 'text-gray-900', 'dark:text-white', 'active');
                btn.classList.add('text-gray-500', 'dark:text-gray-400');
            });
            const activeTab = document.getElementById('tab-' + tabId);
            if(activeTab) {
                activeTab.classList.add('bg-gray-100/60', 'dark:bg-white/8', 'text-gray-900', 'dark:text-white', 'active');
                activeTab.classList.remove('text-gray-500', 'dark:text-gray-400');
            }

            document.querySelectorAll('.tab-content').forEach(c => {
                c.classList.add('hidden');
                c.classList.remove('block');
            });
            const content = document.getElementById('content-' + tabId);
            if(content) {
                content.classList.remove('hidden');
                content.classList.add('block');
            }
        }

        // ── SETTINGS MODAL MANAGEMENT ──
        function openSettings() {
            const modal = document.getElementById('settings-modal');
            const panel = modal.querySelector('.modal-panel');
            const backdrop = modal.querySelector('.backdrop-el');
            
            modal.classList.remove('invisible', 'pointer-events-none');
            setTimeout(() => {
                panel.classList.remove('opacity-0', 'scale-95', 'translate-y-4');
                panel.classList.add('opacity-100', 'scale-100', 'translate-y-0');
                backdrop.classList.remove('opacity-0');
                backdrop.classList.add('opacity-100');
            }, 10);
            updateSettingsUI();
        }

        function closeSettings() {
            const modal = document.getElementById('settings-modal');
            const panel = modal.querySelector('.modal-panel');
            const backdrop = modal.querySelector('.backdrop-el');
            
            panel.classList.add('opacity-0', 'scale-95', 'translate-y-4');
            panel.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
            backdrop.classList.add('opacity-0');
            backdrop.classList.remove('opacity-100');
            
            setTimeout(() => {
                modal.classList.add('invisible', 'pointer-events-none');
            }, 300);
        }

        // ── USER SETTINGS DISPATCHER ──
        function setTheme(theme) {
            localStorage.setItem('sleauth-theme', theme);
            if (theme === 'dark') document.documentElement.classList.add('dark');
            else document.documentElement.classList.remove('dark');
            updateSettingsUI();
        }

        function setFont(sizePx) {
            localStorage.setItem('sleauth-font', sizePx);
            document.documentElement.style.fontSize = sizePx;
            updateSettingsUI();
        }

        function setStrictness(level) {
            localStorage.setItem('sleauth-strictness', level);
            ['low', 'standard', 'high'].forEach(s => {
                const btn = document.getElementById('strict-' + s);
                if (btn) btn.classList.remove('active');
            });
            const btn = document.getElementById('strict-' + level);
            if (btn) btn.classList.add('active');
        }

        function toggleSetting(type) {
            const el = document.getElementById('toggle-' + type);
            if(!el) return;
            const isActive = el.classList.toggle('active');
            localStorage.setItem('sleauth-toggle-' + type, isActive ? '1' : '0');
            
            if (type === 'motion') {
                if (isActive) document.documentElement.classList.add('reduce-motion');
                else document.documentElement.classList.remove('reduce-motion');
            }
        }

        function triggerClearHistory() {
            openModal(
                'Hapus Riwayat?',
                `<div class="py-2">
                    <p class="mb-6 text-gray-600 dark:text-gray-300 text-base">Apakah Anda yakin ingin menghapus seluruh riwayat pemindaian? Tindakan ini tidak dapat dibatalkan.</p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-end">
                        <button onclick="closeModal()" class="px-5 py-2.5 bg-gray-100 dark:bg-white/8 rounded-xl text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/12 transition-colors w-full sm:w-auto">Batal</button>
                        <button onclick="executeClearHistory()" class="px-5 py-2.5 bg-red-600 text-white rounded-xl text-sm font-semibold hover:bg-red-700 transition-colors w-full sm:w-auto">Hapus Sekarang</button>
                    </div>
                </div>`,
                'max-w-md'
            );
        }

        function executeClearHistory() {
            localStorage.removeItem('sleauth-history');
            closeModal();
            setTimeout(() => {
                if (window.location.pathname.includes('my-history')) window.location.reload();
                else alert('Riwayat berhasil dihapus.');
            }, 300);
        }

        // Sync local storage states dynamically with UI
        function updateSettingsUI() {
            const isDark = document.documentElement.classList.contains('dark');
            const font = localStorage.getItem('sleauth-font') || '16px';
            const strictness = localStorage.getItem('sleauth-strictness') || 'standard';

            document.getElementById('card-light').classList.toggle('border-primary', !isDark);
            document.getElementById('card-light').classList.toggle('border-transparent', isDark);
            document.getElementById('check-light').classList.toggle('hidden', isDark);
            document.getElementById('card-dark').classList.toggle('border-primary', isDark);
            document.getElementById('card-dark').classList.toggle('border-transparent', !isDark);
            document.getElementById('check-dark').classList.toggle('hidden', !isDark);

            document.querySelectorAll('.font-text').forEach(btn => btn.classList.remove('active'));
            const fontBtn = document.getElementById('font-' + font.replace('px', ''));
            if (fontBtn) fontBtn.classList.add('active');

            setStrictness(strictness);

            ['motion', 'metrics', 'history'].forEach(type => {
                const val = localStorage.getItem('sleauth-toggle-' + type);
                const el = document.getElementById('toggle-' + type);
                if (!el) return;
                if (val === '1' || (val === null && type === 'history')) el.classList.add('active');
                else el.classList.remove('active');
            });
        }

        document.addEventListener('DOMContentLoaded', updateSettingsUI);

        // ── GLOBAL ALERT MODAL SYNC ──
        function openModal(title, bodyHtml, size = 'max-w-2xl') {
            const modal = document.getElementById('global-modal');
            const panel = document.getElementById('modal-panel');
            const backdrop = modal.querySelector('.backdrop-el');

            document.getElementById('modal-title-el').textContent = title;
            document.getElementById('modal-body-el').innerHTML = bodyHtml;
            panel.className = `modal-panel modal-glass w-full ${size} rounded-2xl shadow-2xl opacity-0 scale-95 translate-y-4 transition-all duration-300 pointer-events-auto flex flex-col max-h-[85vh] relative z-10`;

            modal.classList.remove('invisible', 'pointer-events-none');
            setTimeout(() => {
                panel.classList.remove('opacity-0', 'scale-95', 'translate-y-4');
                panel.classList.add('opacity-100', 'scale-100', 'translate-y-0');
                backdrop.classList.remove('opacity-0');
                backdrop.classList.add('opacity-100');
            }, 10);
        }

        function closeModal() {
            const modal = document.getElementById('global-modal');
            const panel = document.getElementById('modal-panel');
            const backdrop = modal.querySelector('.backdrop-el');
            
            panel.classList.add('opacity-0', 'scale-95', 'translate-y-4');
            panel.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
            backdrop.classList.add('opacity-0');
            backdrop.classList.remove('opacity-100');
            
            setTimeout(() => {
                modal.classList.add('invisible', 'pointer-events-none');
            }, 300);
        }
    </script>
</body>
</html>