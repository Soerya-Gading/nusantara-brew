@extends('layouts.dashboard')
@section('title', 'Profil Kedai — Nusantara Brew')
@section('topbar_title', 'Profil kedai')
@section('topbar_context', $shop->name)

@section('content')
<header class="page-header">
    <div>
        <h1 class="page-title">Profil kedai</h1>
        <p class="page-subtitle">Informasi ini tampil pada katalog publik.</p>
    </div>
    <span class="badge {{ $shop->status === 'active' ? 'badge-success' : 'badge-warning' }}">
        {{ match ($shop->status) { 'active' => 'Disetujui platform', 'inactive' => 'Dinonaktifkan platform', default => 'Menunggu persetujuan' } }}
    </span>
</header>

<div class="settings-grid">
    <section class="card dash-panel">
        <h2 class="panel-title">Informasi kedai</h2>
        <form method="POST" action="{{ route('owner.shop.update') }}">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label for="shop-name" class="form-label">Nama kedai</label>
                <input id="shop-name" name="name" class="form-control" value="{{ old('name', $shop->name) }}" maxlength="120" required>
            </div>
            <div class="form-group">
                <label for="shop-address" class="form-label">Alamat</label>
                <input id="shop-address" name="address" class="form-control" value="{{ old('address', $shop->address) }}" maxlength="255" required>
            </div>
            <div class="form-group">
                <label for="shop-hours" class="form-label">Jam buka</label>
                <input id="shop-hours" name="opening_hours_text" class="form-control" value="{{ old('opening_hours_text', $shop->opening_hours_text) }}" maxlength="100">
                <span class="form-hint">Informasi saja; status menerima pesanan diatur terpisah.</span>
            </div>
            <div class="form-group">
                <label for="shop-description" class="form-label">Deskripsi</label>
                <textarea id="shop-description" name="description" class="form-control" rows="4">{{ old('description', $shop->description) }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
        </form>
    </section>

    <section class="card dash-panel">
        <h2 class="panel-title">Penerimaan pesanan</h2>
        <p class="text-sm text-muted">Menutup penerimaan menghentikan pesanan baru. Pesanan yang sudah dibayar tetap harus diselesaikan.</p>
        <div class="switch-row">
            <div>
                <strong>{{ $shop->is_accepting_orders ? 'Menerima pesanan' : 'Tidak menerima pesanan' }}</strong>
                <p class="text-xs text-muted">Diperbarui {{ $shop->updated_at }} WIB</p>
            </div>
            <form method="POST" action="{{ route('owner.shop.acceptance') }}" style="display:inline;">
                @csrf
                @method('PUT')
                <input type="hidden" name="is_accepting_orders" value="{{ $shop->is_accepting_orders ? 0 : 1 }}">
                <button type="submit" class="btn btn-secondary">{{ $shop->is_accepting_orders ? 'Tutup penerimaan' : 'Buka penerimaan' }}</button>
            </form>
        </div>
        <hr class="panel-divider">
        <p class="text-xs text-muted">Status persetujuan platform hanya dapat diubah administrator.</p>
    </section>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/settings.css') }}">
@endsection
