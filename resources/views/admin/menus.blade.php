@extends('layouts.app')
@section('title', 'Manajemen Menu')
@section('content')
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 fw-bold">Tambah Menu</h1>
                    <p class="small text-secondary">Kosongkan menu induk untuk membuat menu utama.</p>
                    <form method="post" action="{{ route('admin.menus.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Menu induk</label>
                            <select name="parent_id" class="form-select">
                                <option value="">— Menu utama —</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Judul</label>
                            <input name="title" class="form-control" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis halaman</label>
                            <select name="content_type" class="form-select content-type-select" data-target="newMenuContent">
                                <option value="none">Menu induk tanpa halaman</option>
                                <option value="link">Link / URL</option>
                                <option value="file">File untuk di-download</option>
                                <option value="upload">Halaman upload file pribadi</option>
                                <option value="exam_minutes">Form berita acara ujian</option>
                            </select>
                        </div>
                        <div id="newMenuContent">
                            <div class="mb-3 menu-link-field"><label class="form-label">URL / Link / Alamat halaman</label><input name="url" class="form-control" placeholder="/dashboard, /dokumen-guru, atau https://..."></div>
                            <div class="mb-3 menu-file-field d-none"><label class="form-label">File halaman</label><input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png"></div>
                        </div>
                        <div class="form-text mb-3">Untuk halaman upload atau berita acara ujian, gunakan alamat internal seperti /dokumen-guru atau /berita-acara-ujian.</div>
                        <div class="row g-3">
                            <div class="col-7">
                                <label class="form-label">Ikon Font Awesome</label>
                                <input name="icon" class="form-control" placeholder="fa-solid fa-link">
                            </div>
                            <div class="col-5">
                                <label class="form-label">Urutan</label>
                                <input type="number" min="0" name="sort_order" value="0" class="form-control">
                            </div>
                        </div>
                        <div class="form-check my-4">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked id="active">
                            <label class="form-check-label" for="active">Tampilkan menu</label>
                        </div>
                        <button class="btn btn-primary w-100">Simpan Menu</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 fw-bold mb-0">Menu & Submenu</h1>
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
            </div>
            <div class="card">
                <div class="list-group list-group-flush">
                    @forelse($menus as $menu)
                        <div class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-center gap-3">
                                <div class="flex-grow-1">
                                    <strong>{{ $menu->title }}</strong>
                                    <span class="badge {{ $menu->is_active ? 'text-bg-success' : 'text-bg-secondary' }} ms-2">
                                        {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <small class="d-block text-secondary mt-1">{{ $menu->content_type === 'file' ? $menu->original_name : ($menu->url ?: 'Menu induk') }}</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editMenu{{ $menu->id }}">
                                        <i class="fa-solid fa-pen me-1"></i>Edit
                                    </button>
                                    <form method="post" action="{{ route('admin.menus.destroy', $menu) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus menu ini?')">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @foreach($menu->children as $child)
                                <div class="d-flex justify-content-between align-items-center gap-3 small text-secondary mt-2 ms-3">
                                    <div>↳ {{ $child->title }} <span class="text-muted">{{ $child->content_type === 'file' ? $child->original_name : ($child->url ?: 'Tanpa halaman') }}</span></div>
                                    <div class="d-flex gap-2 flex-shrink-0">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editMenu{{ $child->id }}" aria-label="Edit submenu {{ $child->title }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form method="post" action="{{ route('admin.menus.destroy', $child) }}" onsubmit="return confirm('Hapus submenu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" aria-label="Hapus submenu {{ $child->title }}"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>

                                <div class="modal fade" id="editMenu{{ $child->id }}" tabindex="-1" aria-labelledby="editMenuLabel{{ $child->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="post" action="{{ route('admin.menus.update', $child) }}" enctype="multipart/form-data">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold" id="editMenuLabel{{ $child->id }}">Edit Submenu</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label for="parent{{ $child->id }}" class="form-label fw-semibold">Menu induk</label>
                                                        <select name="parent_id" id="parent{{ $child->id }}" class="form-select">
                                                            @foreach($parents as $parent)
                                                                <option value="{{ $parent->id }}" @selected($child->parent_id === $parent->id)>{{ $parent->title }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="title{{ $child->id }}" class="form-label fw-semibold">Judul</label>
                                                        <input name="title" id="title{{ $child->id }}" class="form-control" value="{{ $child->title }}" required maxlength="100">
                                                    </div>
                                                    <div class="mb-3"><label for="type{{ $child->id }}" class="form-label fw-semibold">Jenis halaman</label><select name="content_type" id="type{{ $child->id }}" class="form-select content-type-select" data-target="menuContent{{ $child->id }}"><option value="none" @selected($child->content_type === 'none')>Tanpa halaman</option><option value="link" @selected($child->content_type === 'link')>Link / URL</option><option value="file" @selected($child->content_type === 'file')>File untuk di-download</option><option value="upload" @selected($child->content_type === 'upload')>Halaman upload file pribadi</option><option value="exam_minutes" @selected($child->content_type === 'exam_minutes')>Form berita acara ujian</option></select></div>
                                                    <div id="menuContent{{ $child->id }}"><div class="mb-3 menu-link-field"><label for="url{{ $child->id }}" class="form-label fw-semibold">URL / Link</label><input name="url" id="url{{ $child->id }}" class="form-control" value="{{ $child->url }}" placeholder="/dashboard atau https://..."></div><div class="mb-3 menu-file-field {{ $child->content_type === 'file' ? '' : 'd-none' }}"><label class="form-label fw-semibold">Ganti file <span class="fw-normal text-secondary">(opsional)</span></label><input type="file" name="file" class="form-control" data-optional="1" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png"></div></div>
                                                    <div class="row g-3">
                                                        <div class="col-md-7">
                                                            <label for="icon{{ $child->id }}" class="form-label fw-semibold">Ikon Font Awesome <span class="fw-normal text-secondary">(opsional)</span></label>
                                                            <input name="icon" id="icon{{ $child->id }}" class="form-control" value="{{ $child->icon }}" placeholder="fa-solid fa-link">
                                                        </div>
                                                        <div class="col-md-5">
                                                            <label for="sort{{ $child->id }}" class="form-label fw-semibold">Urutan</label>
                                                            <input type="number" min="0" name="sort_order" id="sort{{ $child->id }}" value="{{ $child->sort_order }}" class="form-control">
                                                        </div>
                                                    </div>
                                                    <div class="form-check mt-4">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($child->is_active) id="active{{ $child->id }}">
                                                        <label class="form-check-label" for="active{{ $child->id }}">Tampilkan submenu</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="modal fade" id="editMenu{{ $menu->id }}" tabindex="-1" aria-labelledby="editMenuLabel{{ $menu->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="post" action="{{ route('admin.menus.update', $menu) }}" enctype="multipart/form-data">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <div>
                                                <h5 class="modal-title fw-bold" id="editMenuLabel{{ $menu->id }}">Edit Menu</h5>
                                                <small class="text-secondary">Perbarui informasi menu atau submenu.</small>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="mb-3">
                                                <label for="parent{{ $menu->id }}" class="form-label fw-semibold">Menu induk</label>
                                                <select name="parent_id" id="parent{{ $menu->id }}" class="form-select">
                                                    <option value="">— Menu utama —</option>
                                                    @foreach($parents->where('id', '!=', $menu->id) as $parent)
                                                        <option value="{{ $parent->id }}" @selected($menu->parent_id === $parent->id)>{{ $parent->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label for="title{{ $menu->id }}" class="form-label fw-semibold">Judul</label>
                                                <input name="title" id="title{{ $menu->id }}" class="form-control" value="{{ old('title', $menu->title) }}" required maxlength="100">
                                            </div>
                                            <div class="mb-3"><label for="type{{ $menu->id }}" class="form-label fw-semibold">Jenis halaman</label><select name="content_type" id="type{{ $menu->id }}" class="form-select content-type-select" data-target="menuContent{{ $menu->id }}"><option value="none" @selected(($menu->content_type ?? 'none') === 'none')>Tanpa halaman</option><option value="link" @selected(($menu->content_type ?? 'link') === 'link')>Link / URL</option><option value="file" @selected($menu->content_type === 'file')>File untuk di-download</option><option value="upload" @selected($menu->content_type === 'upload')>Halaman upload file pribadi</option><option value="exam_minutes" @selected($menu->content_type === 'exam_minutes')>Form berita acara ujian</option></select></div>
                                            <div id="menuContent{{ $menu->id }}"><div class="mb-3 menu-link-field"><label for="url{{ $menu->id }}" class="form-label fw-semibold">URL / Link</label><input name="url" id="url{{ $menu->id }}" class="form-control" value="{{ old('url', $menu->url) }}" placeholder="/dashboard atau https://..."></div><div class="mb-3 menu-file-field {{ $menu->content_type === 'file' ? '' : 'd-none' }}"><label class="form-label fw-semibold">Ganti file <span class="fw-normal text-secondary">(opsional)</span></label><input type="file" name="file" class="form-control" data-optional="1" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png"></div></div>
                                            <div class="row g-3">
                                                <div class="col-md-7">
                                                    <label for="icon{{ $menu->id }}" class="form-label fw-semibold">Ikon Font Awesome <span class="fw-normal text-secondary">(opsional)</span></label>
                                                    <input name="icon" id="icon{{ $menu->id }}" class="form-control" value="{{ old('icon', $menu->icon) }}" placeholder="fa-solid fa-link">
                                                </div>
                                                <div class="col-md-5">
                                                    <label for="sort{{ $menu->id }}" class="form-label fw-semibold">Urutan</label>
                                                    <input type="number" min="0" name="sort_order" id="sort{{ $menu->id }}" value="{{ old('sort_order', $menu->sort_order) }}" class="form-control">
                                                </div>
                                            </div>
                                            <div class="form-check mt-4">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $menu->is_active)) id="active{{ $menu->id }}">
                                                <label class="form-check-label" for="active{{ $menu->id }}">Tampilkan menu</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-secondary">Belum ada menu.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.modal[id^="editMenu"]').forEach(function (modal) {
            document.body.appendChild(modal);
        });
        document.querySelectorAll('.content-type-select').forEach(function (select) {
            function toggleContent() {
                const container = document.getElementById(select.dataset.target);
                const isLink = select.value === 'link' || select.value === 'upload' || select.value === 'exam_minutes';
                const isFile = select.value === 'file';
                container.querySelector('.menu-link-field').classList.toggle('d-none', !isLink);
                container.querySelector('.menu-file-field').classList.toggle('d-none', !isFile);
                container.querySelector('[name="url"]').required = isLink;
                container.querySelector('[name="file"]').required = isFile && !container.querySelector('[name="file"]').hasAttribute('data-optional');
            }
            select.addEventListener('change', toggleContent);
            toggleContent();
        });
    });
</script>
