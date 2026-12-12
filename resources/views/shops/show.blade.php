@extends('layouts.app')

@section('title', $shop->name . ' — Nusantara Brew')

@section('content')
<div class="container">

    {{-- ─── Breadcrumb / Kembali ─────────────────────────────────────────── --}}
    <nav class="back-nav" aria-label="Navigasi balik">
        <a href="{{ route('shops.index') }}" class="back-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Toko
        </a>
    </nav>

    @if($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom:var(--space-4);">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ─── Info Header Toko ─────────────────────────────────────────────── --}}
    <div class="shop-header-card">
        {{-- Logo kedai, fallback ke inisial dua huruf --}}
        @if($shop->logo_url)
            <img src="{{ $shop->logo_url }}" alt="Logo {{ $shop->name }}" class="shop-header-logo">
        @else
            <div class="shop-header-logo shop-logo-placeholder" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($shop->name, 0, 2)) }}
            </div>
        @endif

        <div class="shop-header-info">
            <div class="shop-header-top">
                <h1 class="shop-header-name">{{ $shop->name }}</h1>
                @if($shop->is_accepting_orders)
                    <span class="badge badge-success">
                        <span class="badge-dot"></span>Menerima Pesanan
                    </span>
                @else
                    <span class="badge badge-neutral">
                        <span class="badge-dot"></span>Tutup Sementara
                    </span>
                @endif
            </div>

            <p class="shop-header-address">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 21c-4.5-4.5-7-8-7-11a7 7 0 0114 0c0 3-2.5 6.5-7 11z"/>
                    <circle cx="12" cy="10" r="2"/>
                </svg>
                {{ $shop->address }}
            </p>

            <p class="shop-header-desc">{{ $shop->description }}</p>
        </div>
    </div>

    {{-- ─── Daftar Menu per Kategori ─────────────────────────────────────── --}}
    <section aria-labelledby="menu-heading">
        <h2 id="menu-heading" class="sr-only">Menu</h2>

        @if($groupedMenus->isNotEmpty())
            <div class="menu-toolbar">
                <nav class="chips" aria-label="Kategori menu">
                    @foreach($groupedMenus as $categoryId => $items)
                        <a href="#kategori-{{ $categoryId }}" class="category-pill" data-category-link>{{ $categories->get($categoryId)?->name ?? 'Lainnya' }}</a>
                    @endforeach
                </nav>
                <div class="menu-toolbar-search">
                    <label for="menu-search" class="sr-only">Cari menu</label>
                    <input id="menu-search" type="search" class="form-control" placeholder="Cari menu" autocomplete="off" data-menu-filter>
                </div>
            </div>
            <p class="filter-empty" data-menu-none role="status" hidden>Tidak ada menu yang cocok.</p>
        @endif

        @forelse($groupedMenus as $categoryId => $items)
            @php $category = $categories->get($categoryId) @endphp

            <div class="menu-category-block" id="kategori-{{ $categoryId }}" data-category>
                <h3 class="menu-category-heading">
                    {{ $category ? $category->name : 'Lainnya' }}
                </h3>

                <div class="menu-grid" role="list">
                    @foreach($items as $menu)
                    @php $soldOut = ! $menu->is_available || $menu->stock === 0; @endphp
                    <article class="menu-card{{ $soldOut ? ' menu-card--unavailable' : '' }}"
                             data-menu-card data-search="{{ mb_strtolower($menu->name . ' ' . $menu->description) }}"
                             id="menu-{{ $menu->id }}" role="listitem">

                        <div class="menu-card-img-wrap">
                            @if($menu->image_url ?? null)
                                <img src="{{ $menu->image_url }}" alt="Foto {{ $menu->name }}" class="menu-card-img" loading="lazy">
                            @else
                                <span class="menu-card-img-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($menu->name, 0, 1)) }}</span>
                            @endif
                        </div>

                        <div class="menu-card-body">
                            <div class="menu-card-top">
                                <h4 class="menu-card-name">{{ $menu->name }}</h4>
                                @if($soldOut)
                                    <span class="badge badge-neutral menu-habis-badge">Habis</span>
                                @endif
                            </div>

                            <p class="menu-card-desc">{{ $menu->description }}</p>

                            <div class="menu-card-footer">
                                <span class="menu-price">
                                    Rp {{ number_format($menu->price, 0, ',', '.') }}
                                </span>
                                @if(! $soldOut)
                                    <span class="menu-stock-tag">Stok: {{ $menu->stock }}</span>
                                @endif
                            </div>

                            <button type="button" class="menu-detail-trigger"
                                    data-menu-dialog
                                    data-id="{{ $menu->id }}"
                                    data-name="{{ $menu->name }}"
                                    data-description="{{ $menu->description }}"
                                    data-price="Rp {{ number_format($menu->price, 0, ',', '.') }}"
                                    data-unit-price="{{ $menu->price }}"
                                    data-stock="{{ $menu->stock }}"
                                    data-image="{{ $menu->image_url ?? '' }}"
                                    data-open="{{ $shop->is_accepting_orders ? '1' : '0' }}"
                                    data-available="{{ $soldOut ? '0' : '1' }}">
                                {{ $soldOut || ! $shop->is_accepting_orders ? 'Lihat detail' : 'Pilih' }}<span class="sr-only"> {{ $menu->name }}</span>
                            </button>
                        </div>

                    </article>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="menu-empty-state">
                <p>Menu belum tersedia untuk kedai ini.</p>
            </div>
        @endforelse
    </section>

    @if(session('conflict_shop'))
        <div class="card" style="margin-bottom:var(--space-4);background:#fff3cd;border:1px solid #ffeeba;padding:var(--space-4);">
            <h3 style="color:#856404;margin-top:0;">Ganti Kedai?</h3>
            <p>{{ session('conflict_shop')['message'] }}</p>
            <form method="POST" action="{{ route('cart.switch-shop') }}" style="display:inline;">
                @csrf
                <input type="hidden" name="menu_id" value="{{ session('conflict_shop')['menu_id'] }}">
                <input type="hidden" name="quantity" value="{{ session('conflict_shop')['quantity'] }}">
                <input type="hidden" name="note" value="{{ session('conflict_shop')['note'] }}">
                <button type="submit" class="btn btn-primary btn-sm">Ya, kosongkan keranjang & pesan dari kedai ini</button>
            </form>
            <a href="{{ url()->current() }}" class="btn btn-secondary btn-sm" style="margin-left:var(--space-2);">Batal</a>
        </div>
    @endif

    <dialog class="menu-dialog" id="menu-dialog" aria-labelledby="menu-dialog-name">
        <form method="POST" action="{{ route('cart.items.store') }}" class="menu-dialog-inner">
            @csrf
            <input type="hidden" name="menu_id" id="menu-dialog-id" value="">
            <button type="button" class="menu-dialog-close" id="menu-dialog-close" aria-label="Tutup detail menu">&times;</button>
            <div class="menu-dialog-img-wrap" id="menu-dialog-img-wrap" hidden>
                <img id="menu-dialog-img" class="menu-dialog-img" src="" alt="">
            </div>
            <h3 id="menu-dialog-name" class="menu-dialog-name"></h3>
            <p id="menu-dialog-description" class="menu-dialog-description"></p>
            <div class="menu-dialog-meta">
                <strong id="menu-dialog-price" class="menu-dialog-price"></strong>
                <span id="menu-dialog-stock" class="menu-stock-tag"></span>
            </div>
            <div class="form-group" style="margin-top:var(--space-3);margin-bottom:var(--space-3);">
                <label for="menu-dialog-note-input" class="form-label" style="font-size:var(--font-size-xs);">Catatan pesanan (opsional)</label>
                <input type="text" name="note" id="menu-dialog-note-input" class="form-control" placeholder="Contoh: Tanpa gula, es sedikit" maxlength="500">
            </div>
            <p id="menu-dialog-note" class="menu-dialog-note" hidden></p>
            <div class="menu-dialog-buy">
                <div class="stepper" data-stepper>
                    <button type="button" data-step="-1" aria-label="Kurangi jumlah">&minus;</button>
                    <label for="menu-dialog-qty" class="sr-only">Jumlah porsi</label>
                    <input id="menu-dialog-qty" type="number" name="quantity" min="1" max="99" value="1" required>
                    <button type="button" data-step="1" aria-label="Tambah jumlah">+</button>
                </div>
                <button type="submit" class="btn btn-primary" id="menu-dialog-add">
                    <span>Tambah ke keranjang</span>
                    <span id="menu-dialog-subtotal"></span>
                </button>
            </div>
            <p class="menu-dialog-hint">Keranjang hanya bisa memuat menu dari satu kedai.</p>
        </form>
    </dialog>

</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/menu-dialog.js') }}" defer></script>
<script src="{{ asset('assets/js/menu-filter.js') }}" defer></script>
@endsection

@section('styles')
<style>
/* ─── Navigasi balik ─────────────────────────────────────────────────────── */
.back-nav {
    margin-bottom: var(--space-5);
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: var(--space-2);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    color: var(--color-ink-muted);
    text-decoration: none;
    transition: color var(--transition-fast);
}

.back-link:hover {
    color: var(--color-primary);
    text-decoration: none;
}

/* ─── Header toko: logo placeholder ─────────────────────────────────────── */
.shop-logo-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: var(--color-primary-light);
    color: var(--color-primary);
    font-size: 1.5rem;
    font-weight: var(--font-weight-bold);
    letter-spacing: -0.02em;
    user-select: none;
}

/* Baris atas: nama + badge sejajar */
.shop-header-top {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    flex-wrap: wrap;
    margin-bottom: var(--space-2);
}

.shop-header-name {
    font-size: var(--font-size-2xl);
    font-weight: var(--font-weight-bold);
    color: var(--color-ink);
}

/* Alamat toko */
.shop-header-address {
    display: inline-flex;
    align-items: center;
    gap: var(--space-1);
    font-size: var(--font-size-sm);
    color: var(--color-ink-muted);
    margin-bottom: var(--space-3);
}

/* Deskripsi toko */
.shop-header-desc {
    font-size: var(--font-size-sm);
    color: var(--color-ink-muted);
    line-height: var(--line-height-relaxed);
    max-width: 600px;
}

/* Responsive: tumpuk logo di mobile */
@media (max-width: 540px) {
    .shop-header-card {
        flex-direction: column;
        gap: var(--space-4);
    }
    .shop-header-logo {
        width: 60px !important;
        height: 60px !important;
        font-size: 1.1rem !important;
    }
}

/* ─── Judul seksi menu ───────────────────────────────────────────────────── */
.menu-section-title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
    color: var(--color-ink);
    margin-bottom: var(--space-6);
    padding-bottom: var(--space-3);
    border-bottom: 1px solid var(--color-border);
}

/* ─── Blok kategori ──────────────────────────────────────────────────────── */
.menu-category-block {
    margin-bottom: var(--space-8);
}

.menu-category-heading {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
    color: var(--color-ink-muted);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    font-size: 0.75rem;
    margin-bottom: var(--space-4);
}

/* ─── Foto menu & fallback ───────────────────────────────────────────────── */
.menu-card-img-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, var(--color-primary-light), var(--color-surface-muted));
    color: var(--color-primary);
    font-size: 2.5rem;
    font-weight: var(--font-weight-bold);
    letter-spacing: -0.03em;
    user-select: none;
}

.menu-card--unavailable .menu-card-img {
    filter: grayscale(1);
}

/* ─── Menu card: atas (nama + badge habis) ───────────────────────────────── */
.menu-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: var(--space-2);
    margin-bottom: var(--space-1);
}

.menu-habis-badge {
    flex-shrink: 0;
    margin-top: 2px;
}

/* Kartu menu habis: sedikit redup */
.menu-card--unavailable {
    opacity: 0.6;
}

.menu-card--unavailable .menu-card-name {
    text-decoration: line-through;
    text-decoration-color: var(--color-ink-subtle);
}

/* ─── Empty state menu ───────────────────────────────────────────────────── */
.menu-empty-state {
    padding: var(--space-10) 0;
    text-align: center;
    color: var(--color-ink-muted);
    font-size: var(--font-size-sm);
}

/* ─── Dialog detail menu ─────────────────────────────────────────────────── */
.menu-dialog {
    width: min(440px, calc(100vw - 32px));
    max-height: calc(100dvh - 32px);
    overflow-y: auto;
    padding: 0;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-lg);
    background: var(--color-surface);
    color: var(--color-ink);
}

.menu-dialog::backdrop {
    background: rgba(28, 22, 18, .45);
}

.menu-dialog-inner {
    padding: clamp(20px, 5vw, 28px);
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
}

.menu-dialog-close {
    align-self: flex-end;
    background: none;
    border: 0;
    font-size: 1.5rem;
    line-height: 1;
    color: var(--color-ink-muted);
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
}

.menu-dialog-img-wrap {
    width: 100%;
    height: 190px;
    border-radius: var(--radius-md);
    overflow: hidden;
    background: var(--color-surface-muted);
}

.menu-dialog-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.menu-dialog-name {
    font-size: 1.15rem;
    font-weight: var(--font-weight-semibold);
}

.menu-dialog-description {
    font-size: var(--font-size-sm);
    color: var(--color-ink-muted);
    line-height: var(--line-height-relaxed);
}

.menu-dialog-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--space-3);
    padding: var(--space-3) 0;
    border-top: 1px solid var(--color-border);
    border-bottom: 1px solid var(--color-border);
}

.menu-dialog-price {
    font-size: 1.05rem;
    color: var(--color-primary);
}

.menu-dialog-note {
    font-size: var(--font-size-sm);
    color: var(--color-danger-text, #b3261e);
}

.menu-dialog-hint {
    font-size: var(--font-size-xs);
    color: var(--color-ink-subtle);
    text-align: center;
}
</style>
@endsection
