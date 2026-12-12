@extends('layouts.dashboard')
@section('title', 'Kasir — Nusantara Brew')
@section('topbar_title', 'Kasir')
@section('topbar_context', $shop->name)

@section('content')
<div class="pos-layout">
    <section class="pos-catalog" aria-labelledby="pos-menu-title">
        <div class="page-header">
            <div>
                <h1 class="page-title" id="pos-menu-title">Pilih menu</h1>
                <p class="page-subtitle">Pesanan dibuat atas nama pelanggan di kedai.</p>
            </div>
        </div>

        <div class="pos-search">
            <label class="sr-only" for="pos-search">Cari menu</label>
            <input id="pos-search" type="search" class="form-control" placeholder="Cari menu" data-pos-search>
        </div>

        @foreach($categories as $category)
            <div class="pos-category" data-pos-category>
                <h2 class="pos-category-title">{{ $category->name }}</h2>
                <div class="pos-menu-grid">
                    @foreach($category->menus as $menu)
                        <button type="button" class="pos-menu-card" data-pos-item data-id="{{ $menu->id ?? '' }}" data-name="{{ $menu->name }}" data-price="{{ $menu->price }}" data-stock="{{ $menu->stock }}" @if($menu->stock === 0 || (isset($menu->is_available) && !$menu->is_available)) data-sold-out="1" @endif>
                            <span class="pos-menu-thumb">
                                @if($menu->image_url ?? null)
                                    <img src="{{ $menu->image_url }}" alt="" class="pos-menu-thumb-img" loading="lazy">
                                @else
                                    <span class="pos-menu-thumb-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($menu->name, 0, 1)) }}</span>
                                @endif
                            </span>
                            <span class="pos-menu-info">
                                <span class="pos-menu-name">{{ $menu->name }}</span>
                                <span class="pos-menu-price">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                @if($menu->stock === 0)
                                    <span class="badge badge-danger">Habis</span>
                                @else
                                    <span class="pos-menu-stock">Stok {{ $menu->stock }}</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach

        <p class="text-sm text-muted" data-pos-empty hidden>Tidak ada menu yang cocok.</p>
    </section>

    <aside class="pos-cart" aria-labelledby="pos-cart-title">
        <div class="pos-cart-head">
            <h2 id="pos-cart-title">Pesanan baru</h2>
            <span class="badge badge-neutral" data-pos-count>0 item</span>
        </div>

        <ul class="pos-cart-list" data-pos-list>
            <li class="pos-cart-empty" data-pos-placeholder>Belum ada item. Pilih menu di sebelah kiri.</li>
        </ul>

        <form method="POST" action="{{ route('pos.store') }}" class="pos-checkout">
            @csrf
            <div data-pos-inputs></div>
            <div class="form-group">
                <label for="pos-name" class="form-label">Nama pelanggan</label>
                <input id="pos-name" name="customer_name" class="form-control" maxlength="120" required value="{{ old('customer_name') }}">
            </div>
            <div class="form-group">
                <label for="pos-phone" class="form-label">Telepon pelanggan <span class="text-muted">(opsional)</span></label>
                <input id="pos-phone" name="customer_phone" type="tel" class="form-control" maxlength="30" value="{{ old('customer_phone') }}">
            </div>
            <div class="form-group">
                <label for="pos-fulfillment" class="form-label">Layanan</label>
                <select id="pos-fulfillment" name="fulfillment_type" class="form-control" data-pos-fulfillment>
                    <option value="dine_in" @selected(old('fulfillment_type', 'dine_in') === 'dine_in')>Dine-in</option>
                    <option value="pickup" @selected(old('fulfillment_type') === 'pickup')>Pickup</option>
                </select>
            </div>
            <div class="form-group" data-pos-table-group>
                <label for="pos-table" class="form-label">Nomor / label meja</label>
                <input id="pos-table" name="table_label" class="form-control" maxlength="30" placeholder="Contoh: A3" value="{{ old('table_label') }}">
            </div>
            <div class="form-group">
                <label for="pos-payment" class="form-label">Pembayaran</label>
                <select id="pos-payment" name="payment_method" class="form-control">
                    <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai</option>
                    <option value="qris_simulation" @selected(old('payment_method') === 'qris_simulation')>QRIS simulasi</option>
                </select>
            </div>

            <div class="pos-total">
                <span>Total</span>
                <strong data-pos-total>Rp 0</strong>
            </div>

            <button type="submit" class="btn btn-primary btn-block" data-pos-submit disabled>Buat pesanan</button>
            <p class="text-xs text-muted">Stok dan pembayaran diverifikasi server saat pesanan dibuat.</p>
        </form>
    </aside>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/tables.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/pos.css') }}">
@endsection

@section('scripts')
<script src="{{ asset('assets/js/pos.js') }}" defer></script>
@endsection
