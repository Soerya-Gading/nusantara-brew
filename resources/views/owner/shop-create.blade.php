@extends('layouts.dashboard')
@section('title', 'Ajukan Kedai — Nusantara Brew')
@section('topbar_title', 'Ajukan kedai')

@section('content')
<header class="page-header">
    <div>
        <h1 class="page-title">Ajukan kedai</h1>
        <p class="page-subtitle">Kedai tampil di katalog publik setelah disetujui admin platform.</p>
    </div>
</header>

<section class="card dash-panel">
    <h2 class="panel-title">Informasi kedai</h2>
    <form method="POST" action="{{ route('owner.shop.store') }}">
        @csrf
        <div class="form-group">
            <label for="shop-name" class="form-label">Nama kedai</label>
            <input id="shop-name" name="name" class="form-control" value="{{ old('name') }}" maxlength="120" required>
        </div>
        <div class="form-group">
            <label for="shop-address" class="form-label">Alamat</label>
            <input id="shop-address" name="address" class="form-control" value="{{ old('address') }}" maxlength="255" required>
        </div>
        <div class="form-group">
            <label for="shop-phone" class="form-label">Telepon <span class="text-muted">(opsional)</span></label>
            <input id="shop-phone" name="phone" type="tel" class="form-control" value="{{ old('phone') }}" maxlength="30">
        </div>
        <div class="form-group">
            <label for="shop-hours" class="form-label">Jam buka <span class="text-muted">(opsional)</span></label>
            <input id="shop-hours" name="opening_hours_text" class="form-control" value="{{ old('opening_hours_text') }}" maxlength="100" placeholder="Contoh: Setiap hari, 08.00–22.00">
        </div>
        <div class="form-group">
            <label for="shop-description" class="form-label">Deskripsi <span class="text-muted">(opsional)</span></label>
            <textarea id="shop-description" name="description" class="form-control" rows="4">{{ old('description') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">Kirim pengajuan</button>
    </form>
</section>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/settings.css') }}">
@endsection
