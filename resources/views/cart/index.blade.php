@extends('layouts.app')

@section('title', 'Keranjang — Nusantara Brew')

@section('content')
<div class="container">
    <header class="cart-page-heading">
        <h1>Keranjang</h1>
        <p class="text-muted">Periksa pilihan Anda sebelum melanjutkan pemesanan.</p>
    </header>

    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom: var(--space-4);">
            {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning" style="margin-bottom: var(--space-4);">
            {{ session('warning') }}
        </div>
    @endif
    @if($errors->has('cart'))
        <div class="alert alert-danger" style="margin-bottom: var(--space-4);">
            {{ $errors->first('cart') }}
        </div>
    @endif

    <!-- disabled -->
    @if(isset($cart) && $cart->items->isNotEmpty())
        <div class="cart-layout">
            <section class="card cart-panel" aria-labelledby="cart-shop">
                <h2 id="cart-shop">{{ $cart->shop_name }}</h2>
                <p class="text-muted">Satu keranjang untuk satu kedai.</p>
                @foreach($cart->items as $item)
                    <article class="cart-item">
                        @php($cartImage = data_get($item, 'menu.image_url') ?? data_get($item, 'image_url'))
                        @if($cartImage)
                            <img src="{{ $cartImage }}" alt="Foto {{ $item->name }}" class="cart-item-thumb" loading="lazy">
                        @endif
                        <div class="cart-item-info">
                            <h3 class="cart-item-title">{{ $item->name }}</h3>
                            <p class="cart-item-price">Rp {{ number_format($item->unit_price, 0, ',', '.') }} / porsi</p>
                            @if($item->note)
                                <p class="cart-item-note">{{ $item->note }}</p>
                            @endif
                            <div class="cart-item-actions">
                                @if(request()->routeIs('preview.cart'))
                                    <label for="quantity-{{ $item->menu_id ?? $loop->iteration }}">Jumlah</label>
                                    <input id="quantity-{{ $item->menu_id ?? $loop->iteration }}" type="number" min="1" max="99" value="{{ $item->quantity }}" disabled>
                                    <button type="button" class="btn btn-secondary btn-sm" disabled>Ubah catatan</button>
                                    <button type="button" class="btn btn-secondary btn-sm" disabled>Hapus</button>
                                @else
                                    <form method="POST" action="{{ route('cart.items.update', $item->id) }}" style="display:inline-flex;align-items:center;gap:var(--space-2);flex-wrap:wrap;">
                                        @csrf
                                        @method('PATCH')
                                        <label for="quantity-{{ $item->id }}" class="sr-only">Jumlah {{ $item->name }}</label>
                                        <span class="stepper" data-stepper data-autosubmit>
                                            <button type="button" data-step="-1" aria-label="Kurangi {{ $item->name }}">&minus;</button>
                                            <input id="quantity-{{ $item->id }}" name="quantity" type="number" min="1" max="{{ min(99, max(1, $item->menu?->stock ?? 99)) }}" value="{{ $item->quantity }}">
                                            <button type="button" data-step="1" aria-label="Tambah {{ $item->name }}">+</button>
                                        </span>
                                        <label for="note-{{ $item->id }}" class="sr-only">Catatan</label>
                                        <input id="note-{{ $item->id }}" name="note" type="text" maxlength="500" value="{{ $item->note }}" placeholder="Catatan (opsional)" class="cart-note-input">
                                        <button type="submit" class="btn btn-secondary btn-sm">Simpan catatan</button>
                                    </form>
                                    <form method="POST" action="{{ route('cart.items.destroy', $item->id) }}" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <strong class="cart-line-total">Rp {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</strong>
                    </article>
                @endforeach
                <a href="{{ route('shops.index') }}" class="cart-back-link">Kembali ke daftar kedai</a>
            </section>
            <aside class="card cart-panel cart-summary" aria-labelledby="cart-summary-title">
                <h2 id="cart-summary-title">Ringkasan pesanan</h2>
                <dl>
                    <div><dt>Jumlah porsi</dt><dd>{{ $cart->items->sum('quantity') }}</dd></div>
                    <div class="cart-summary-total"><dt>Total</dt><dd>Rp {{ number_format($cart->total_amount, 0, ',', '.') }}</dd></div>
                </dl>
                @if(request()->routeIs('preview.cart'))
                    <button type="button" class="btn btn-primary btn-block" disabled>Lanjut Checkout</button>
                @else
                    <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-block" style="text-align:center;display:block;text-decoration:none;">Lanjut Checkout</a>
                @endif
            </aside>
        </div>
    @else
    <section class="cart-empty" aria-labelledby="cart-empty-title">
        @include('partials.logo-mark', ['class' => 'logo-mark--lg'])
        <h2 id="cart-empty-title">Keranjang Anda masih kosong</h2>
        <p>Temukan kedai pilihan, lalu pilih menu yang ingin Anda nikmati.</p>
        <a href="{{ route('shops.index') }}" class="btn btn-primary">Jelajahi Kedai</a>
    </section>
    @endif
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/cart.css') }}">
@endsection
