@extends('layouts.app')

@section('content')
<style>
    :root {
        --c-ink: #18181b; --c-canvas: #ffffff; --c-surface: #fafafa;
        --c-error: #b30000; --c-error-soft: #fdecec;
        --c-hairline: #e4e4e7; --c-muted: #6b6b76;
    }
    .dark {
        --c-ink: #f4f4f5; --c-canvas: #111117; --c-surface: #17171e;
        --c-error: #ff6b6b; --c-error-soft: rgba(255,107,107,0.12);
        --c-hairline: #2e2e38; --c-muted: #9999a8;
    }

    .hoax-card {
        background: var(--c-canvas);
        border: 1px solid var(--c-hairline);
        border-radius: 16px;
        transition: border-color .2s, transform .2s;
    }
    .hoax-card:hover {
        border-color: var(--c-error);
        transform: translateY(-2px);
    }

    .card-in {
        opacity: 0;
        transform: translateY(10px);
        animation: cardIn .4s ease forwards;
    }
    @keyframes cardIn { to { opacity:1; transform:translateY(0); } }

    .search-bar {
        background: var(--c-canvas);
        border: 1px solid var(--c-hairline);
        border-radius: 16px;
        transition: border-color .2s;
    }
    .search-bar:focus-within { border-color: var(--c-ink); }

    .cat-badge {
        font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
        padding: 3px 9px; border-radius: 999px;
        border: 1px solid; white-space: nowrap;
    }
    .cat-politik   { background: rgba(239,68,68,.10);  color: #dc2626; border-color: #fca5a5; }
    .cat-kesehatan { background: rgba(16,185,129,.10); color: #059669; border-color: #6ee7b7; }
    .cat-agama     { background: rgba(245,158,11,.10); color: #d97706; border-color: #fcd34d; }
    .cat-penipuan  { background: rgba(168,85,247,.10); color: #7c3aed; border-color: #c4b5fd; }
    .cat-bencana   { background: rgba(249,115,22,.10); color: #ea580c; border-color: #fdba74; }
    .cat-umum      { background: rgba(107,114,128,.10);color: #4b5563; border-color: #d1d5db; }

    .dark .cat-politik   { background: rgba(239,68,68,.15);  color: #f87171; border-color: rgba(239,68,68,.35); }
    .dark .cat-kesehatan { background: rgba(16,185,129,.15); color: #34d399; border-color: rgba(16,185,129,.35); }
    .dark .cat-agama     { background: rgba(245,158,11,.15); color: #fbbf24; border-color: rgba(245,158,11,.35); }
    .dark .cat-penipuan  { background: rgba(168,85,247,.15); color: #a78bfa; border-color: rgba(168,85,247,.35); }
    .dark .cat-bencana   { background: rgba(249,115,22,.15); color: #fb923c; border-color: rgba(249,115,22,.35); }
    .dark .cat-umum      { background: rgba(107,114,128,.15);color: #9ca3af; border-color: rgba(107,114,128,.35); }

    select option { background: var(--c-canvas); color: var(--c-ink); }
</style>

<div class="max-w-6xl mx-auto px-2">

    {{-- ── HEADER ── --}}
    <div class="mb-10">
        <p class="text-[11px] font-mono uppercase tracking-[.12em] mb-3" style="color: var(--c-muted);">
            Database &middot; TurnBackHoax.id
        </p>
        <div class="flex items-end justify-between gap-4 flex-wrap">
            <h1 class="text-3xl font-bold tracking-tight" style="font-family:'Plus Jakarta Sans',sans-serif; color: var(--c-ink);">
                Arsip Berita Hoaks
            </h1>
            @if(isset($latestHoaxes) && $latestHoaxes->total() > 0)
                <span class="text-sm font-mono pb-1" style="color: var(--c-muted);">
                    {{ number_format($latestHoaxes->total()) }} artikel ditemukan
                </span>
            @endif
        </div>
        <div class="mt-5 h-px" style="background: var(--c-hairline);"></div>
    </div>

    {{-- ── SEARCH & FILTER ── --}}
    <form action="{{ route('latest-hoax') }}" method="GET" class="mb-10">
        <div class="search-bar flex flex-col sm:flex-row items-stretch gap-0">

            {{-- Search input --}}
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[18px] pointer-events-none" style="color: var(--c-muted);">search</span>
                <input type="text" name="q" value="{{ $searchQuery ?? '' }}"
                    placeholder="Cari judul berita hoaks..."
                    class="w-full pl-11 pr-4 py-3 bg-transparent border-none focus:ring-0 text-sm"
                    style="color: var(--c-ink);">
            </div>

            {{-- Divider --}}
            <div class="hidden sm:block w-px self-stretch" style="background: var(--c-hairline); margin: 8px 0;"></div>

            {{-- Category --}}
            <div class="relative">
                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[16px] pointer-events-none" style="color: var(--c-muted);">label</span>
                <select name="category"
                    class="w-full sm:w-48 pl-10 pr-4 py-3 bg-transparent border-none focus:ring-0 text-sm font-medium appearance-none cursor-pointer"
                    style="color: var(--c-ink);">
                    <option value="">Semua Kategori</option>
                    <option value="Politik"   {{ ($categoryFilter ?? '') == 'Politik'   ? 'selected' : '' }}>Politik</option>
                    <option value="Kesehatan" {{ ($categoryFilter ?? '') == 'Kesehatan' ? 'selected' : '' }}>Kesehatan</option>
                    <option value="Agama"     {{ ($categoryFilter ?? '') == 'Agama'     ? 'selected' : '' }}>Agama</option>
                    <option value="Penipuan"  {{ ($categoryFilter ?? '') == 'Penipuan'  ? 'selected' : '' }}>Penipuan / Scam</option>
                    <option value="Bencana"   {{ ($categoryFilter ?? '') == 'Bencana'   ? 'selected' : '' }}>Bencana Alam</option>
                </select>
            </div>

            {{-- Divider --}}
            <div class="hidden sm:block w-px self-stretch" style="background: var(--c-hairline); margin: 8px 0;"></div>

            {{-- Submit --}}
            <button type="submit"
                class="flex items-center justify-center gap-2 px-6 py-3 text-sm font-semibold rounded-[15px] transition-all active:scale-95"
                style="background: var(--c-ink); color: var(--c-canvas);">
                <span class="material-symbols-outlined text-[17px]">filter_list</span>
                Filter
            </button>
        </div>

        {{-- Active filter chips --}}
        @if(!empty($searchQuery) || !empty($categoryFilter))
        <div class="flex items-center gap-2 mt-3 flex-wrap">
            <span class="text-[11px] font-mono uppercase tracking-wider" style="color: var(--c-muted);">Filter aktif:</span>
            @if(!empty($searchQuery))
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border" style="background: var(--c-surface); border-color: var(--c-hairline); color: var(--c-ink);">
                    <span class="material-symbols-outlined text-[12px]">search</span>
                    "{{ $searchQuery }}"
                </span>
            @endif
            @if(!empty($categoryFilter))
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border" style="background: var(--c-error-soft); border-color: var(--c-error); color: var(--c-error);">
                    <span class="material-symbols-outlined text-[12px]">label</span>
                    {{ $categoryFilter }}
                </span>
            @endif
            <a href="{{ route('latest-hoax') }}"
               class="inline-flex items-center gap-1 text-xs font-medium transition-opacity hover:opacity-70"
               style="color: var(--c-muted);">
                <span class="material-symbols-outlined text-[14px]">close</span>
                Reset
            </a>
        </div>
        @endif
    </form>

    {{-- ── GRID ARTIKEL ── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($latestHoaxes as $i => $hoax)
            <div class="hoax-card card-in flex flex-col" style="animation-delay: {{ min($i * 60, 400) }}ms;">

                {{-- Top: kategori + tahun --}}
                <div class="px-5 pt-5 pb-4 flex items-center justify-between border-b" style="border-color: var(--c-hairline);">
                    @php
                        $cat = strtolower($hoax['category'] ?? '');
                        $catClass = match(true) {
                            str_contains($cat, 'politik')   => 'cat-politik',
                            str_contains($cat, 'kesehatan') => 'cat-kesehatan',
                            str_contains($cat, 'agama')     => 'cat-agama',
                            str_contains($cat, 'penipuan') || str_contains($cat, 'scam') => 'cat-penipuan',
                            str_contains($cat, 'bencana')   => 'cat-bencana',
                            default                         => 'cat-umum',
                        };
                    @endphp
                    <a href="{{ route('latest-hoax', ['category' => $hoax['category']]) }}" class="cat-badge {{ $catClass }} hover:opacity-80 transition-opacity">
                        {{ $hoax['category'] ?? 'UMUM' }}
                    </a>
                    <span class="text-[11px] font-mono" style="color: var(--c-muted);">{{ $hoax['published_year'] }}</span>
                </div>

                {{-- Body --}}
                <div class="px-5 py-4 flex-1 flex flex-col">
                    <h3 class="text-[15px] font-semibold leading-snug mb-3 line-clamp-2" style="color: var(--c-ink);">
                        {{ $hoax['title'] }}
                    </h3>
                    <p class="text-sm leading-relaxed line-clamp-3 flex-1" style="color: var(--c-muted);">
                        {{ Str::limit($hoax['content'], 130) }}
                    </p>
                </div>

                {{-- Footer --}}
                <div class="px-5 pb-5 pt-3 border-t" style="border-color: var(--c-hairline);">
                    <a href="{{ $hoax['source_url'] }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-sm font-semibold transition-colors hover:opacity-70"
                       style="color: var(--c-error);">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        Lihat Sumber Asli
                    </a>
                </div>

            </div>
        @empty
            <div class="col-span-1 md:col-span-2 lg:col-span-3 py-20 flex flex-col items-center text-center">
                <div class="w-14 h-14 rounded-full flex items-center justify-center mb-5" style="background: var(--c-surface); border: 1px solid var(--c-hairline);">
                    <span class="material-symbols-outlined text-[26px]" style="color: var(--c-muted);">search_off</span>
                </div>
                <h3 class="text-base font-bold mb-2" style="color: var(--c-ink);">Data Tidak Ditemukan</h3>
                <p class="text-sm max-w-xs" style="color: var(--c-muted);">
                    Coba gunakan kata kunci lain atau pilih kategori yang berbeda.
                </p>
                <a href="{{ route('latest-hoax') }}"
                   class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-medium border transition-colors"
                   style="border-color: var(--c-hairline); color: var(--c-ink);">
                    <span class="material-symbols-outlined text-[16px]">refresh</span>
                    Tampilkan semua
                </a>
            </div>
        @endforelse
    </div>

    {{-- ── PAGINATION ── --}}
    @if(isset($latestHoaxes) && $latestHoaxes->hasPages())
    <div class="mt-12 flex items-center justify-center gap-1">
        {{-- Prev --}}
        @if($latestHoaxes->onFirstPage())
            <span class="w-10 h-10 flex items-center justify-center rounded-full opacity-30 cursor-not-allowed" style="border: 1px solid var(--c-hairline); color: var(--c-muted);">
                <span class="material-symbols-outlined text-[18px]">chevron_left</span>
            </span>
        @else
            <a href="{{ $latestHoaxes->previousPageUrl() }}"
               class="w-10 h-10 flex items-center justify-center rounded-full border transition-colors hover:opacity-70"
               style="border-color: var(--c-hairline); color: var(--c-ink);">
                <span class="material-symbols-outlined text-[18px]">chevron_left</span>
            </a>
        @endif

        {{-- Page numbers --}}
        @foreach($latestHoaxes->getUrlRange(max(1, $latestHoaxes->currentPage()-2), min($latestHoaxes->lastPage(), $latestHoaxes->currentPage()+2)) as $page => $url)
            @if($page == $latestHoaxes->currentPage())
                <span class="w-10 h-10 flex items-center justify-center rounded-full text-sm font-bold"
                      style="background: var(--c-ink); color: var(--c-canvas);">{{ $page }}</span>
            @else
                <a href="{{ $url }}"
                   class="w-10 h-10 flex items-center justify-center rounded-full text-sm font-medium border transition-colors hover:opacity-70"
                   style="border-color: var(--c-hairline); color: var(--c-ink);">{{ $page }}</a>
            @endif
        @endforeach

        {{-- Next --}}
        @if($latestHoaxes->hasMorePages())
            <a href="{{ $latestHoaxes->nextPageUrl() }}"
               class="w-10 h-10 flex items-center justify-center rounded-full border transition-colors hover:opacity-70"
               style="border-color: var(--c-hairline); color: var(--c-ink);">
                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
            </a>
        @else
            <span class="w-10 h-10 flex items-center justify-center rounded-full opacity-30 cursor-not-allowed" style="border: 1px solid var(--c-hairline); color: var(--c-muted);">
                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
            </span>
        @endif
    </div>
    @endif

</div>
@endsection