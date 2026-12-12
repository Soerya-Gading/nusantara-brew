@extends('layouts.dashboard')
@section('title', 'Kategori Menu — Nusantara Brew')
@section('topbar_title', 'Kategori menu')
@section('topbar_context', $shop->name)

@section('content')
<header class="page-header">
    <div>
        <h1 class="page-title">Kategori menu</h1>
        <p class="page-subtitle">Urutan menentukan susunan kategori pada katalog publik.</p>
    </div>
    <button type="button" class="btn btn-primary" onclick="document.getElementById('add-category-dialog').showModal()">Tambah kategori</button>
</header>

<dialog id="add-category-dialog" style="padding:var(--space-4);border-radius:var(--radius-md);border:1px solid var(--color-border);max-width:460px;width:100%;">
    <form method="POST" action="{{ route('owner.categories.store') }}">
        @csrf
        <h3 style="margin-top:0;">Tambah Kategori</h3>
        <div class="form-group">
            <label class="form-label" for="cat-name">Nama Kategori</label>
            <input class="form-control" id="cat-name" name="name" maxlength="80" required placeholder="Contoh: Minuman Non-Kopi">
        </div>
        <div class="form-group">
            <label class="form-label" for="cat-desc">Deskripsi</label>
            <textarea class="form-control" id="cat-desc" name="description" rows="2" placeholder="Deskripsi singkat..."></textarea>
        </div>
        <div class="form-group">
            <label class="form-label" for="cat-sort">Urutan Tampil</label>
            <input class="form-control" id="cat-sort" name="sort_order" type="number" value="0">
        </div>
        <div style="display:flex;gap:var(--space-2);justify-content:flex-end;margin-top:var(--space-3);">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('add-category-dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="edit-category-dialog" style="padding:var(--space-4);border-radius:var(--radius-md);border:1px solid var(--color-border);max-width:460px;width:100%;">
    <form method="POST" id="edit-category-form" action="#">
        @csrf
        @method('PUT')
        <h3 style="margin-top:0;">Ubah Kategori</h3>
        <div class="form-group">
            <label class="form-label" for="edit-cat-name">Nama Kategori</label>
            <input class="form-control" id="edit-cat-name" name="name" maxlength="80" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-cat-desc">Deskripsi</label>
            <textarea class="form-control" id="edit-cat-desc" name="description" rows="2"></textarea>
        </div>
        <div class="form-group">
            <label class="form-label" for="edit-cat-sort">Urutan Tampil</label>
            <input class="form-control" id="edit-cat-sort" name="sort_order" type="number">
        </div>
        <div style="display:flex;gap:var(--space-2);justify-content:flex-end;margin-top:var(--space-3);">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('edit-category-dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Kategori</th>
                <th scope="col">Jumlah menu</th>
                <th scope="col">Urutan</th>
                <th scope="col">Status</th>
                <th scope="col">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($categories as $category)
                <tr>
                    <td>
                        <strong>{{ $category->name }}</strong>
                        <span class="table-sub">{{ $category->description }}</span>
                    </td>
                    <td>{{ $category->menu_count }}</td>
                    <td>{{ $category->sort_order }}</td>
                    <td>
                        <span class="badge {{ $category->is_active ? 'badge-success' : 'badge-neutral' }}">
                            {{ $category->is_active ? 'Aktif' : 'Diarsipkan' }}
                        </span>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="btn btn-secondary btn-sm"
                                onclick="openEditCategory({{ $category->id }}, @js($category->name), @js($category->description ?? ''), {{ (int) $category->sort_order }})">
                                Ubah
                            </button>
                            <form method="POST" action="{{ route('owner.categories.update', $category->id) }}" style="display:inline;">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $category->name }}">
                                <input type="hidden" name="description" value="{{ $category->description }}">
                                <input type="hidden" name="sort_order" value="{{ $category->sort_order }}">
                                <input type="hidden" name="is_active" value="{{ $category->is_active ? 0 : 1 }}">
                                <button type="submit" class="btn btn-secondary btn-sm">{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<p class="text-xs text-muted" style="margin-top:var(--space-3);">Kategori yang sudah memiliki menu tidak dihapus permanen; gunakan status arsip.</p>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/tables.css') }}">
@endsection

@section('scripts')
<script>
function openEditCategory(id, name, description, sortOrder) {
    const form = document.getElementById('edit-category-form');
    form.action = '{{ url("/owner/kategori") }}/' + id;
    document.getElementById('edit-cat-name').value = name;
    document.getElementById('edit-cat-desc').value = description;
    document.getElementById('edit-cat-sort').value = sortOrder;
    document.getElementById('edit-category-dialog').showModal();
}
</script>
@endsection
