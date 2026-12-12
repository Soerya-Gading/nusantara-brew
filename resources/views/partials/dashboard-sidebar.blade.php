@php
    $account = $account ?? (object) ['name' => 'Hendra Wijaya', 'role_label' => 'Pemilik'];

    // Tautan aktif hanya untuk halaman yang sudah tersedia.
    $ownerNav = [
        ['label' => 'Ringkasan', 'route' => 'owner.dashboard'],
        ['label' => 'Antrean pesanan', 'route' => 'owner.orders'],
        ['label' => 'Katalog & stok', 'route' => 'owner.menu'],
        ['label' => 'Kategori menu', 'route' => 'owner.categories'],
        ['label' => 'Profil kedai', 'route' => 'owner.shop'],
        ['label' => 'Penugasan staf', 'route' => 'owner.staff'],
        ['label' => 'Laporan penjualan', 'route' => 'owner.reports'],
    ];
    $staffNav = [
        ['label' => 'Antrean pesanan', 'route' => 'staff.queue'],
        ['label' => 'Kasir', 'route' => 'staff.pos'],
        ['label' => 'Riwayat kedai', 'route' => 'staff.history'],
    ];
    $adminNav = [
        ['label' => 'Ringkasan platform', 'route' => 'admin.dashboard'],
        ['label' => 'Persetujuan kedai', 'route' => 'admin.shops'],
        ['label' => 'Manajemen pengguna', 'route' => 'admin.users'],
    ];

    $nav = $nav ?? $ownerNav;
@endphp

<aside class="dash-sidebar" id="dash-sidebar" aria-label="Navigasi panel">
    <div class="sidebar-header">
        <a href="{{ url('/') }}" class="sidebar-brand">
            @include('partials.logo-mark', ['class' => 'logo-mark--sm'])
            <span>Nusantara Brew</span>
        </a>
        <span class="sidebar-role-badge">{{ $account->role_label }}</span>
    </div>

    <nav class="sidebar-nav">
        @foreach($nav as $item)
            @if(!empty($item['route']))
                <a href="{{ route($item['route']) }}"
                   class="sidebar-link {{ request()->routeIs($item['route']) ? 'active' : '' }}"
                   @if(request()->routeIs($item['route'])) aria-current="page" @endif>
                    @include('partials.nav-icon', ['route' => $item['route']])
                    {{ $item['label'] }}
                </a>
            @else
                <span class="sidebar-link is-pending" aria-disabled="true">
                    {{ $item['label'] }}
                    <span class="sidebar-pending">Segera</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <p class="sidebar-user">{{ $account->name }}</p>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;padding:0;">
            @csrf
            <button type="submit" class="sidebar-signout" style="cursor:pointer;border:none;background:none;width:100%;text-align:left;">Keluar</button>
        </form>
    </div>
</aside>
