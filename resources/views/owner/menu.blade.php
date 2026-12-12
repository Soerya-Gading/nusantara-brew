@extends('layouts.dashboard')
@section('title', 'Katalog & Stok — Nusantara Brew')
@section('topbar_title', 'Katalog & stok')
@section('topbar_context', $shop->name)

@section('content')
<header class="page-header">
    <div>
        <h1 class="page-title">Katalog &amp; stok</h1>
        <p class="page-subtitle">Stok menunjukkan porsi yang masih bisa dijual, bukan bahan baku.</p>
    </div>
    <!-- disabled -->
    <button type="button" class="btn btn-primary" onclick="document.getElementById('add-menu-dialog').showModal()">Tambah menu</button>
</header>

@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:var(--space-4);">
        <ul style="margin:0;padding-left:1.1rem;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<dialog id="add-menu-dialog" style="padding:var(--space-4);border-radius:var(--radius-md);border:1px solid var(--color-border);max-width:500px;width:100%;">
    <form method="POST" action="{{ route('owner.menu.store') }}" enctype="multipart/form-data">
        @csrf
        <h3 style="margin-top:0;">Tambah Menu Baru</h3>
        <div class="form-group">
            <label class="form-label" for="menu-name">Nama Menu</label>
            <input class="form-control" id="menu-name" name="name" required placeholder="Contoh: Kopi Tubruk">
        </div>
        <div class="form-group">
            <label class="form-label" for="menu-category">Kategori</label>
            <select class="form-control" id="menu-category" name="category_id" required>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="menu-price">Harga (Rp)</label>
            <input class="form-control" id="menu-price" name="price" type="number" min="1" required placeholder="25000">
        </div>
        <div class="form-group">
            <label class="form-label" for="menu-stock">Stok Awal (Porsi)</label>
            <input class="form-control" id="menu-stock" name="stock" type="number" min="0" required value="10">
        </div>
        <div class="form-group">
            <label class="form-label" for="menu-desc">Deskripsi</label>
            <textarea class="form-control" id="menu-desc" name="description" rows="2" placeholder="Deskripsi menu..."></textarea>
        </div>
        <div class="form-group">
            <label class="form-label" for="menu-image">Foto Menu <span class="text-muted text-xs">(opsional, JPEG/PNG/WebP maks 2 MB)</span></label>
            <input class="form-control" id="menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            @error('image')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div style="display:flex;gap:var(--space-2);justify-content:flex-end;margin-top:var(--space-3);">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('add-menu-dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Menu</button>
        </div>
    </form>
</dialog>

<dialog id="edit-menu-dialog" style="padding:var(--space-4);border-radius:var(--radius-md);border:1px solid var(--color-border);max-width:500px;width:100%;">
    <form method="POST" id="edit-menu-form" action="#" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <h3 style="margin-top:0;">Ubah Menu</h3>
        <div class="form-group">
            <label class="form-label" for="edit-menu-name">Nama Menu</label>
            <input class="form-control" id="edit-menu-name" name="name" maxlength="120" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-menu-category">Kategori</label>
            <select class="form-control" id="edit-menu-category" name="category_id" required>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-menu-price">Harga (Rp)</label>
            <input class="form-control" id="edit-menu-price" name="price" type="number" min="1" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-menu-desc">Deskripsi</label>
            <textarea class="form-control" id="edit-menu-desc" name="description" rows="2"></textarea>
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-menu-image">Ganti Foto <span class="text-muted text-xs">(opsional, JPEG/PNG/WebP maks 2 MB)</span></label>
            <input class="form-control" id="edit-menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            <label style="display:flex;align-items:center;gap:var(--space-2);margin-top:var(--space-2);font-size:var(--font-size-sm);">
                <input type="checkbox" id="edit-menu-remove-image" name="remove_image" value="1">
                Hapus foto saat ini
            </label>
            @error('image')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-menu-available">Ketersediaan</label>
            <select class="form-control" id="edit-menu-available" name="is_available">
                <option value="1">Tersedia untuk dijual</option>
                <option value="0">Tidak dijual sementara</option>
            </select>
        </div>
        <div style="display:flex;gap:var(--space-2);justify-content:flex-end;margin-top:var(--space-3);">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('edit-menu-dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<form method="GET" action="{{ route('owner.menu') }}" class="menu-filter">
    <label for="q" class="sr-only">Cari menu</label>
    <input id="q" name="q" class="form-control" value="{{ $query }}" placeholder="Cari nama menu">
    <label for="category" class="sr-only">Kategori</label>
    <select id="category" name="category" class="form-control">
        <option value="">Semua kategori</option>
        @foreach($categories as $category)
            <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <label for="status" class="sr-only">Status katalog</label>
    <select id="status" name="status" class="form-control">
        <option value="">Menu di katalog</option>
        <option value="archived" @selected($showArchived)>Menu diarsipkan</option>
    </select>
    <button type="submit" class="btn btn-secondary">Terapkan</button>
</form>

<div class="table-wrap">
    <table class="table">
        <caption class="sr-only">Daftar menu kedai</caption>
        <thead>
            <tr>
                <th scope="col">Menu</th>
                <th scope="col">Kategori</th>
                <th scope="col">Harga</th>
                <th scope="col">Stok</th>
                <th scope="col">Status</th>
                <th scope="col">Tambah stok</th>
            </tr>
        </thead>
        <tbody>
            @forelse($menus as $menu)
                <tr>
                    <td>
                        <div class="menu-table-cell">
                            @if($menu->image_url)
                                <img src="{{ $menu->image_url }}" alt="Foto {{ $menu->name }}" class="menu-table-thumb" loading="lazy">
                            @else
                                <span class="menu-table-thumb menu-table-thumb--empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($menu->name, 0, 1)) }}</span>
                            @endif
                            <div class="menu-table-text">
                                <strong>{{ $menu->name }}</strong>
                                <span class="table-sub">{{ \Illuminate\Support\Str::limit($menu->description, 70) }}</span>
                            </div>
                        </div>
                    </td>
                    <td>{{ $menu->category_name }}</td>
                    <td>Rp&nbsp;{{ number_format($menu->price, 0, ',', '.') }}</td>
                    <td>{{ $menu->stock }}</td>
                    <td>
                        @if(!$menu->is_active)
                            <span class="badge badge-neutral">Diarsipkan</span>
                        @elseif($menu->stock === 0)
                            <span class="badge badge-danger">Habis</span>
                        @elseif(!$menu->is_available)
                            <span class="badge badge-warning">Tidak dijual</span>
                        @else
                            <span class="badge badge-success">Tersedia</span>
                        @endif
                    </td>
                    <td>
                        <div class="row-actions" style="display:flex;gap:var(--space-2);align-items:center;flex-wrap:wrap;">
                            <form method="POST" action="{{ route('owner.menu.restock', $menu->id) }}" class="restock-form">
                                @csrf
                                <label class="sr-only" for="restock-{{ $menu->id }}">Jumlah tambahan stok {{ $menu->name }}</label>
                                <input id="restock-{{ $menu->id }}" type="number" min="1" max="999" value="1" name="amount">
                                <button type="submit" class="btn btn-secondary btn-sm">Tambah</button>
                            </form>
                            <button type="button" class="btn btn-secondary btn-sm"
                                onclick="openEditMenu({{ $menu->id }}, @js($menu->name), {{ (int) $menu->category_id }}, {{ (int) $menu->price }}, @js($menu->description ?? ''), {{ $menu->is_available ? 1 : 0 }})">
                                Ubah
                            </button>
                            <form method="POST" action="{{ route('owner.menu.archive', $menu->id) }}" style="display:inline;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $menu->is_active ? 0 : 1 }}">
                                <button type="submit" class="btn btn-secondary btn-sm">{{ $menu->is_active ? 'Arsipkan' : 'Pulihkan' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada menu yang cocok dengan pencarian.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<p class="text-xs text-muted" style="margin-top:var(--space-3);">Menambah stok memakai penambahan saldo, bukan menimpa angka lama. Menu tidak dihapus permanen; arsipkan untuk menyembunyikannya dari katalog.</p>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/tables.css') }}">
@endsection

@section('scripts')
<script>
function openEditMenu(id, name, categoryId, price, description, isAvailable) {
    const form = document.getElementById('edit-menu-form');
    form.action = '{{ url("/owner/menu") }}/' + id;
    document.getElementById('edit-menu-name').value = name;
    document.getElementById('edit-menu-category').value = categoryId;
    document.getElementById('edit-menu-price').value = price;
    document.getElementById('edit-menu-desc').value = description;
    document.getElementById('edit-menu-available').value = String(isAvailable);
    document.getElementById('edit-menu-image').value = '';
    document.getElementById('edit-menu-remove-image').checked = false;
    document.getElementById('edit-menu-dialog').showModal();
}
</script>
@endsection
