@extends('layouts.dashboard')
@section('title', 'Persetujuan Kedai — Nusantara Brew')
@section('topbar_title', 'Persetujuan kedai')

@section('content')
<header class="page-header">
    <div>
        <h1 class="page-title">Persetujuan kedai</h1>
        <p class="page-subtitle">Kedai nonaktif tetap menyimpan riwayat pesanan.</p>
    </div>
</header>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Kedai</th>
                <th scope="col">Pemilik</th>
                <th scope="col">Diajukan</th>
                <th scope="col">Status</th>
                <th scope="col">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shops as $shop)
                <tr>
                    <td>
                        <strong>{{ $shop->name }}</strong>
                        <span class="table-sub">{{ $shop->address }}</span>
                    </td>
                    <td>{{ $shop->owner_name }}</td>
                    <td>{{ $shop->submitted_at }}</td>
                    <td>
                        <span class="badge {{ $shop->status === 'active' ? 'badge-success' : ($shop->status === 'pending' ? 'badge-warning' : 'badge-neutral') }}">
                            {{ $shop->status_label }}
                        </span>
                    </td>
                    <td>
                        <div class="row-actions">
                            @if($shop->status === 'pending')
                                <form method="POST" action="{{ route('admin.shops.status', $shop->id) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="btn btn-primary btn-sm">Aktifkan</button>
                                </form>
                                <form method="POST" action="{{ route('admin.shops.status', $shop->id) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="inactive">
                                    <button type="submit" class="btn btn-secondary btn-sm">Tolak</button>
                                </form>
                            @elseif($shop->status === 'active')
                                <form method="POST" action="{{ route('admin.shops.status', $shop->id) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="inactive">
                                    <button type="submit" class="btn btn-secondary btn-sm">Nonaktifkan</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.shops.status', $shop->id) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="btn btn-secondary btn-sm">Aktifkan kembali</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/tables.css') }}">
@endsection
