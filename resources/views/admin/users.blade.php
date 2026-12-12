@extends('layouts.dashboard')
@section('title', 'Manajemen Pengguna — Nusantara Brew')
@section('topbar_title', 'Manajemen pengguna')

@section('content')
<header class="page-header">
    <div>
        <h1 class="page-title">Manajemen pengguna</h1>
        <p class="page-subtitle">Akun pelanggan hanya lahir dari registrasi publik.</p>
    </div>
</header>

<section class="card dash-panel" style="margin-bottom:var(--space-5);">
    <h2 class="panel-title">Buat akun owner, staf, atau admin</h2>
    <p class="text-sm text-muted">Akun operasional tidak bisa mendaftar sendiri. Admin membuatkannya, lalu pemilik kedai menugaskan staf ke kedainya. Akun admin punya akses penuh ke panel ini dan tidak bisa dinonaktifkan dari sini.</p>
    <form method="POST" action="{{ route('admin.users.store') }}" class="inline-form" style="margin-top:var(--space-4);">
        @csrf
        <div class="form-group" style="flex:1 1 200px;margin:0;">
            <label for="new-name" class="form-label">Nama</label>
            <input id="new-name" name="name" class="form-control" maxlength="100" required value="{{ old('name') }}">
        </div>
        <div class="form-group" style="flex:1 1 200px;margin:0;">
            <label for="new-email" class="form-label">Email</label>
            <input id="new-email" name="email" type="email" class="form-control" maxlength="150" required value="{{ old('email') }}">
        </div>
        <div class="form-group" style="flex:1 1 160px;margin:0;">
            <label for="new-phone" class="form-label">Telepon <span class="text-xs text-muted">(opsional)</span></label>
            <input id="new-phone" name="phone" type="tel" class="form-control" maxlength="30" value="{{ old('phone') }}">
        </div>
        <div class="form-group" style="flex:1 1 140px;margin:0;">
            <label for="new-role" class="form-label">Peran</label>
            <select id="new-role" name="role" class="form-control">
                <option value="owner" @selected(old('role') === 'owner')>Owner</option>
                <option value="staff" @selected(old('role', 'staff') === 'staff')>Staf</option>
                <option value="admin" @selected(old('role') === 'admin')>Admin</option>
            </select>
        </div>
        <div class="form-group" style="flex:1 1 160px;margin:0;">
            <label for="new-password" class="form-label">Kata sandi awal</label>
            <input id="new-password" name="password" type="password" class="form-control" minlength="6" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary">Buat akun</button>
    </form>
</section>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">Email</th>
                <th scope="col">Peran</th>
                <th scope="col">Status</th>
                <th scope="col">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                <tr>
                    <td><strong>{{ $user->name }}</strong></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role_label }}</td>
                    <td>
                        <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-neutral' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        @if($user->isAdmin() && $user->is_active)
                            <span class="text-xs text-muted">Akun admin</span>
                        @else
                        <form method="POST" action="{{ route('admin.users.status', $user->id) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                            <button type="submit" class="btn btn-secondary btn-sm">
                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/tables.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/settings.css') }}">
@endsection
