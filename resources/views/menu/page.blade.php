@extends('layouts.app')
@section('title', $menu->title)
@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="text-secondary mb-1">{{ $menu->content_type === 'upload' ? 'Unggah dokumen' : 'Dokumen' }} {{ $menu->title }}</p>
            <h1 class="h3 fw-bold mb-0">{{ $menu->title }}</h1>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Kembali</a>
    </div>

    @if(auth()->user()->isAdmin())
    <div class="card mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Tambah Dokumen</h2>
            <form method="post" action="{{ route('menu-documents.store', $menu) }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-5"><label class="form-label">Judul</label><input name="title" class="form-control" value="{{ old('title') }}" required maxlength="200"></div>
                <div class="col-md-4"><label class="form-label">Terkait kegiatan <span class="text-secondary">(opsional)</span></label><select name="agenda_id" class="form-select"><option value="">Tidak dikaitkan</option>@foreach($agendas as $agenda)<option value="{{ $agenda->id }}" @selected(old('agenda_id') == $agenda->id)>{{ $agenda->date->format('d/m/Y') }} · {{ $agenda->title }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Upload dokumen</label><input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip"></div>
                <div class="col-md-3"><label class="form-label">Link / URL</label><input type="url" name="url" class="form-control" value="{{ old('url') }}" placeholder="https://..."></div>
                <div class="col-md-1"><button class="btn btn-primary w-100"><i class="fa-solid fa-plus"></i></button></div>
            </form>
            <div class="form-text mt-3">Isi salah satu: upload dokumen atau link/URL. File: PDF, Word, Excel, PowerPoint, atau ZIP, maksimal 10 MB.</div>
        </div>
    </div>
    @elseif($menu->content_type === 'upload')
    <div class="card mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Unggah File</h2>
            <form method="post" action="{{ route('menu-documents.store', $menu) }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4"><label class="form-label">Judul</label><input name="title" class="form-control" value="{{ old('title') }}" required maxlength="200"></div>
                <div class="col-md-4"><label class="form-label">Terkait kegiatan <span class="text-secondary">(opsional)</span></label><select name="agenda_id" class="form-select"><option value="">Tidak dikaitkan</option>@foreach($agendas as $agenda)<option value="{{ $agenda->id }}" @selected(old('agenda_id') == $agenda->id)>{{ $agenda->date->format('d/m/Y') }} · {{ $agenda->title }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Pilih file</label><input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip" required></div>
                <div class="col-md-2"><button class="btn btn-primary w-100"><i class="fa-solid fa-upload me-1"></i>Upload</button></div>
            </form>
            <div class="form-text mt-3">File hanya dapat dilihat dan diunduh oleh Anda dan admin. PDF, Word, Excel, PowerPoint, atau ZIP, maksimal 10 MB.</div>
        </div>
    </div>
    @endif

    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(auth()->user()->isAdmin())
    <form method="get" action="{{ url('/'.trim($menu->url, '/')) }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-5">
            <label for="search" class="form-label">Cari dokumen</label>
            <input id="search" name="search" type="search" class="form-control" value="{{ $search }}" maxlength="100" placeholder="Cari judul, nama guru, atau file...">
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>Filter</button></div>
        @if(filled($search))
        <div class="col-auto"><a href="{{ url('/'.trim($menu->url, '/')) }}" class="btn btn-outline-secondary">Reset</a></div>
        @endif
    </form>
    @endif
    <div class="card"><div class="list-group list-group-flush">
        @forelse($tasks as $task)
        <div class="list-group-item p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div><h2 class="h6 fw-bold mb-1">{{ $task->title }}</h2><small class="text-secondary"><i class="fa-solid {{ $task->content_type === 'link' ? 'fa-link' : 'fa-file' }} me-1"></i>{{ $task->created_at->format('d M Y') }}@if(auth()->user()->isAdmin() && $task->uploader) · Diunggah oleh {{ $task->uploader->name }}@endif</small></div>
                <div class="d-flex gap-2">
                    @if($task->content_type === 'link')
                    <a href="{{ $task->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Buka Link</a>
                    @else
                    <a href="{{ route('menu-documents.download', [$menu, $task]) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-download me-1"></i>Download</a>
                    @endif
                    @if(auth()->user()->isAdmin() || $task->uploaded_by === auth()->id())
                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editTask{{ $task->id }}"><i class="fa-solid fa-pen"></i></button>
                    <form method="post" action="{{ route('admin.menu-documents.destroy', [$menu, $task]) }}" onsubmit="return confirm('Hapus dokumen ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="p-5 text-center text-secondary"><i class="fa-solid fa-folder-open fa-2x mb-3"></i><p class="mb-0">Belum ada {{ $menu->title }}.</p></div>
        @endforelse
    </div></div>
    </div>
    @foreach($tasks as $task)
        @if(auth()->user()->isAdmin() || $task->uploaded_by === auth()->id())
        <div class="modal fade" id="editTask{{ $task->id }}" tabindex="-1" aria-labelledby="editTaskLabel{{ $task->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="{{ route('admin.menu-documents.update', [$menu, $task]) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h2 class="h5 modal-title" id="editTaskLabel{{ $task->id }}">Edit {{ $menu->title }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label">Judul</label>
                            <input name="title" class="form-control mb-3" value="{{ $task->title }}" required maxlength="200">
                            <label class="form-label">Terkait kegiatan <span class="text-secondary fw-normal">(opsional)</span></label>
                            <select name="agenda_id" class="form-select mb-3">
                                <option value="">Tidak dikaitkan</option>
                                @foreach($agendas as $agenda)
                                <option value="{{ $agenda->id }}" @selected($task->agenda_id == $agenda->id)>{{ $agenda->date->format('d/m/Y') }} · {{ $agenda->title }}</option>
                                @endforeach
                            </select>
                            <label class="form-label">Ganti file <span class="text-secondary fw-normal">(opsional)</span></label>
                            <input type="file" name="file" class="form-control mb-3" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">
                            @if(auth()->user()->isAdmin())
                            <label class="form-label">Ganti link / URL <span class="text-secondary fw-normal">(opsional)</span></label>
                            <input type="url" name="url" class="form-control" value="{{ $task->url }}" placeholder="https://...">
                            <div class="form-text">Isi file untuk menjadi dokumen atau URL untuk menjadi link.</div>
                            @else
                            <div class="form-text">Ganti file bersifat opsional. Jika dikosongkan, file yang ada tidak berubah.</div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
        @endforeach
</div>
@endsection