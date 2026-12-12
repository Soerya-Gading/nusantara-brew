@extends('layouts.app')

@section('title', 'Nusantara Brew — Satu Platform untuk Semua Rasa Lokal')

@section('content')
<section class="hero" data-hero>
    <div class="container hero-inner">
        <h1 class="hero-title">Temukan seduhan pilihanmu.</h1>
        <p class="hero-desc">Pilih kedai kopi lokal, pesan menunya, lalu ambil sendiri atau nikmati di tempat.</p>

        <form method="GET" action="{{ route('shops.index') }}" role="search" class="hero-search">
            <label for="shop-search" class="sr-only">Cari kedai kopi</label>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input type="search" id="shop-search" name="q" placeholder="Cari nama kedai atau alamat" value="{{ $query }}" autocomplete="off" spellcheck="false" @if($query === '') data-shop-filter @endif>
            <button type="submit" class="btn btn-accent">Cari</button>
        </form>
    </div>
</section>

<div class="container">

    {{-- ─── Header Daftar Toko ──────────────────────────────────────────── --}}
    <section aria-labelledby="stores-heading" class="shops-list-section">
        <div class="shops-list-header">
            <h2 id="stores-heading">
                @if($query !== '')
                    Hasil pencarian untuk &ldquo;{{ $query }}&rdquo;
                @else
                    Kedai Kopi Terdaftar
                @endif
            </h2>
            @if($query !== '')
                <a href="{{ route('shops.index') }}" class="btn btn-secondary btn-sm">Tampilkan semua kedai</a>
            @elseif($shops->isNotEmpty())
                <div class="chips" role="group" aria-label="Saring kedai">
                    <button type="button" class="category-pill active" data-shop-open="0" aria-pressed="true">Semua</button>
                    <button type="button" class="category-pill" data-shop-open="1" aria-pressed="false">Sedang buka</button>
                </div>
            @endif
        </div>

        {{-- ─── Daftar ─────────────────────────────────────────────────── --}}
        @forelse($shops as $shop)
            @if($loop->first)
            <div class="store-grid" role="list">
            @endif

            <article class="store-card" id="store-{{ $shop->id }}" role="listitem"
                     data-shop-card data-open="{{ $shop->is_accepting_orders ? 1 : 0 }}"
                     data-search="{{ mb_strtolower($shop->name . ' ' . $shop->address . ' ' . $shop->description) }}">
                {{-- Logo kedai, fallback ke inisial dua huruf nama toko --}}
                <div class="store-card-img-wrap{{ $shop->logo_url ? '' : ' store-card-placeholder' }}">
                    @if($shop->logo_url)
                        <img src="{{ $shop->logo_url }}" alt="Logo {{ $shop->name }}" class="store-card-img" loading="lazy">
                    @else
                        <div class="store-placeholder-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($shop->name, 0, 2)) }}</div>
                    @endif
                    <div class="store-card-badge">
                        @if($shop->is_accepting_orders)
                            <span class="badge badge-success">
                                <span class="badge-dot"></span>
                                Menerima Pesanan
                            </span>
                        @else
                            <span class="badge badge-neutral">
                                <span class="badge-dot"></span>
                                Tutup Sementara
                            </span>
                        @endif
                    </div>
                </div>

                <div class="store-card-body">
                    <h3 class="store-card-name">{{ $shop->name }}</h3>
                    <p class="store-card-address">{{ $shop->address }}</p>
                    <p class="text-sm" style="color: var(--color-ink-muted); line-height: var(--line-height-relaxed); flex: 1;">
                        {{ $shop->description }}
                    </p>
                    <div class="store-card-hours" style="margin-top: var(--space-4);">
                        <a href="{{ route('shops.show', $shop->slug) }}" class="store-menu-link">
                            Lihat Menu
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </article>

            @if($loop->last)
            </div>{{-- /.store-grid --}}
            <p class="filter-empty" data-shop-none role="status" hidden>Tidak ada kedai yang cocok. Coba kata kunci lain atau tampilkan semua.</p>
            @endif

        @empty
            {{-- ─── Keadaan Kosong ──────────────────────────────────────── --}}
            <div class="shops-empty-state" role="status">
                <div class="shops-empty-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                </div>
                @if($query !== '')
                    <h3>Tidak ada kedai yang cocok</h3>
                    <p>Tidak ada kedai untuk &ldquo;{{ $query }}&rdquo;. Coba kata kunci lain.</p>
                @else
                    <h3>Belum ada kedai aktif</h3>
                    <p>Kedai akan tampil di sini setelah disetujui admin.</p>
                @endif
            </div>
        @endforelse
    </section>

</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/shop-filter.js') }}" defer></script>
@endsection

@section('styles')
<style>
/* ─── Pencarian ──────────────────────────────────────────────────────────── */
.shops-search-section {
    margin-bottom: var(--space-6);
}

.search-form {
    max-width: 480px;
}

/* Tombol hapus pencarian di dalam search bar */
.search-clear-btn {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-ink-subtle);
    display: flex;
    align-items: center;
    text-decoration: none;
    transition: color var(--transition-fast);
}

.search-clear-btn:hover {
    color: var(--color-ink);
}

/* ─── Header bagian toko ─────────────────────────────────────────────────── */
.shops-list-header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: var(--space-4);
    margin-bottom: var(--space-4);
    flex-wrap: wrap;
}

.shops-list-header h2 {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
    color: var(--color-ink);
}

/* ─── Placeholder gambar toko ───────────────────────────────────────────── */
.store-card-placeholder {
    background-color: var(--color-primary-light);
    display: flex;
    align-items: center;
    justify-content: center;
}

.store-placeholder-icon {
    font-size: 1.6rem;
    font-weight: var(--font-weight-bold);
    color: var(--color-primary);
    opacity: 0.4;
    letter-spacing: -0.03em;
    user-select: none;
}

/* ─── Tautan "Lihat Menu" di store-card ──────────────────────────────────── */
.store-menu-link {
    display: inline-flex;
    align-items: center;
    gap: var(--space-1);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-semibold);
    color: var(--color-primary);
    text-decoration: none;
    transition: color var(--transition-fast), gap var(--transition-fast);
}

.store-menu-link:hover {
    color: var(--color-primary-hover);
    gap: var(--space-2);
    text-decoration: none;
}

/* ─── Empty state ────────────────────────────────────────────────────────── */
.shops-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: var(--space-3);
    padding: var(--space-12) var(--space-4);
    background-color: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-lg);
    max-width: 420px;
    margin: 0 auto;
}

.shops-empty-icon {
    color: var(--color-ink-subtle);
    opacity: 0.6;
}

.shops-empty-state h3 {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
    color: var(--color-ink);
}

.shops-empty-state p {
    font-size: var(--font-size-sm);
    color: var(--color-ink-muted);
    max-width: 320px;
}
</style>
@endsection
