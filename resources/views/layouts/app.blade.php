<!doctype html>
<html lang="id" data-bs-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="theme-color" content="#1a237e">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <title>
            @yield('title','Kurikulum SMK Negeri 4 Kendal')
        </title>
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
        <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
        <link rel="icon" href="{{ asset('favicon.png') }}" type="image/x-icon">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
        <link href="{{ asset('css/pwa-install.css') }}?v=2" rel="stylesheet">
        <style>:root{--navy:#1a237e;--orange:#ff6f00}*{font-family:Poppins,sans-serif}body{background:#f6f8fc;padding-bottom:88px}.navbar{background:var(--navy);position:sticky;top:0;z-index:1030}.btn-primary{background:var(--navy);border-color:var(--navy)}.btn-accent{background:var(--orange);border-color:var(--orange);color:#fff}.navbar .btn-sm{min-width:76px}.menu-actions .menu-icon-button{display:inline-flex;align-items:center;justify-content:center;width:38px;height:32px;padding:0}.menu-actions form{display:flex}.menu-actions .btn{white-space:nowrap}.menu-add-button{width:42px;height:38px;padding:0}.card{border:0;border-radius:1rem;box-shadow:0 6px 22px #17255412;transition:.2s}.card:hover{transform:translateY(-4px);box-shadow:0 12px 28px #17255422}.badge-akan_datang{background:#198754}.badge-berlangsung{background:var(--orange)}.badge-selesai{background:#6c757d}.hero{background:linear-gradient(120deg,#1a237e,#283593);color:#fff;border-radius:0 0 2rem 2rem}.agenda-date{color:var(--orange);font-weight:700}.toast-container{z-index:2000}.site-footer{position:fixed;right:0;bottom:0;left:0;z-index:1020}@media(max-width:767.98px){.menu-add-button{width:100%}}@media(prefers-color-scheme:dark){html[data-bs-theme=auto] body{background:#171922}}</style>
    </head>
    <body>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container"><a class="navbar-brand fw-bold" href="{{ route('home') }}"><i class="fa-solid fa-book-reader me-2"></i>Kurikulum App</a><button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse">
        <ul class="navbar-nav ms-auto align-items-lg-center">
            @auth
            <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
            @if(auth()->user()->isAdmin())
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.menus.index') }}">Menu</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.students.index') }}">Siswa</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.teachers') }}">Guru</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.reports') }}">Laporan</a></li>
            @endif
            @if(auth()->user()->role === 'guru')
            <li class="nav-item"><a class="nav-link" href="{{ route('guru.students.index') }}">Data Siswa</a></li>
            @endif
            @foreach($navigationMenus as $menu)
            <li class="nav-item @if($menu->activeChildren->isNotEmpty()) dropdown @endif">
                @if($menu->activeChildren->isNotEmpty())
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">{{ $menu->title }}</a>
                <ul class="dropdown-menu">
                    @foreach($menu->activeChildren as $child)
                    <li>@if($child->file_path)<a class="dropdown-item" href="{{ route('menu.open', $child) }}">{{ $child->title }} <i class="fa-solid fa-download ms-1 small"></i></a>@elseif($child->url)<a class="dropdown-item" href="{{ str_starts_with($child->url, '/') && !str_starts_with($child->url, '//') ? $child->url : route('menu.open', $child) }}">{{ $child->title }}</a>@else<span class="dropdown-item-text">{{ $child->title }}</span>@endif</li>
                    @endforeach
                </ul>
                @elseif($menu->url || $menu->file_path)
                <a class="nav-link" href="{{ $menu->file_path ? route('menu.open', $menu) : (str_starts_with($menu->url, '/') && !str_starts_with($menu->url, '//') ? $menu->url : route('menu.open', $menu)) }}">{{ $menu->title }} @if($menu->file_path)<i class="fa-solid fa-download ms-1 small"></i>@endif</a>
                @else
                <span class="nav-link">{{ $menu->title }}</span>
                @endif
            </li>
            @endforeach
            <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}"><i class="fa-solid fa-user-gear me-1"></i>Profil</a></li>
            <li class="nav-item ms-lg-2">
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-light">Logout</button>
                </form>
            </li>
            @else
            <li class="nav-item"><a class="btn btn-sm btn-outline-light ms-lg-2" href="{{ route('login') }}">Login</a></li>
            @endauth
        </ul>
    </div>
    </div>
</nav>
<aside id="pwa-install" class="pwa-install" aria-labelledby="pwa-install-title" aria-live="polite" hidden>
    <button id="pwa-install-dismiss" class="pwa-install-dismiss" type="button" aria-label="Tutup pemberitahuan instalasi">&times;</button>
    <div class="pwa-install-heading"><span class="pwa-install-icon" aria-hidden="true"><i class="fa-solid fa-book-open"></i></span><div><h2 id="pwa-install-title">Pasang Kurikulum App</h2><p>Akses agenda kurikulum dengan lebih cepat.</p></div></div>
    <p id="pwa-install-help" class="pwa-install-help" hidden></p>
    <button id="pwa-install-action" class="pwa-install-action" type="button"><i class="fa-solid fa-download me-2" aria-hidden="true"></i>Install aplikasi</button>
</aside>
@if(session('success'))
<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast show text-bg-success">
        <div class="d-flex">
            <div class="toast-body"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}</div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
@endif
<main>@yield('content')</main><footer class="site-footer bg-dark text-white mt-5 py-4"><div class="container d-flex flex-column flex-md-row justify-content-between gap-2"><span>© {{ date('Y') }} SMK Negeri 4 Kendal — Kurikulum</span><span>Made with ❤️ by ITSkanifo.</span></div></footer><script src="{{ asset('js/pwa-install.js') }}?v=3" defer></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script>document.querySelectorAll('.toast').forEach(t=>setTimeout(()=>bootstrap.Toast.getOrCreateInstance(t).hide(),3000));document.querySelectorAll('form.needs-validation').forEach(f=>f.addEventListener('submit',e=>{if(!f.checkValidity()){e.preventDefault();e.stopPropagation()}f.classList.add('was-validated')}));</script></body></html>
