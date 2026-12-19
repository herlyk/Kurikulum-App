@extends('layouts.app')
@section('title', $agenda->exists ? 'Edit Agenda' : 'Tambah Agenda')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between mb-3">
                <h1 class="h3 fw-bold">{{ $agenda->exists ? 'Edit Agenda' : 'Tambah Agenda' }}</h1>
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
            </div>
            <div class="card">
                <div class="card-body p-4">
                    <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate action="{{ $agenda->exists ? route('agenda.update', $agenda) : route('agenda.store') }}">
                        @csrf
                        @if($agenda->exists) @method('PUT') @endif
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Judul kegiatan</label>
                                <input name="title" value="{{ old('title', $agenda->title) }}" required maxlength="200" class="form-control @error('title') is-invalid @enderror">
                                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal mulai</label>
                                <input type="date" name="date" value="{{ old('date', $agenda->date?->format('Y-m-d')) }}" required class="form-control @error('date') is-invalid @enderror">
                                @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal selesai</label>
                                <input type="date" name="date_end" value="{{ old('date_end', $agenda->date_end?->format('Y-m-d')) }}" required class="form-control @error('date_end') is-invalid @enderror">
                                @error('date_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Waktu mulai</label>
                                <input type="time" name="time_start" value="{{ old('time_start', substr((string) $agenda->time_start, 0, 5)) }}" required class="form-control @error('time_start') is-invalid @enderror">
                                @error('time_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Waktu selesai</label>
                                <input type="time" name="time_end" value="{{ old('time_end', substr((string) $agenda->time_end, 0, 5)) }}" required class="form-control @error('time_end') is-invalid @enderror">
                                @error('time_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat</label>
                                <input name="location" value="{{ old('location', $agenda->location) }}" required class="form-control @error('location') is-invalid @enderror">
                                @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kategori</label>
                                <select name="category" required class="form-select @error('category') is-invalid @enderror">
                                    <option value="">Pilih kategori</option>
                                    @foreach(['akademik'=>'Akademik','eskul'=>'Ekstrakurikuler','rapat'=>'Rapat','kegiatan_khusus'=>'Kegiatan Khusus','lainnya'=>'Lainnya'] as $key=>$label)
                                    <option value="{{ $key }}" @selected(old('category', $agenda->category) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="description" rows="4" required class="form-control @error('description') is-invalid @enderror">{{ old('description', $agenda->description) }}</textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">File pendukung <span class="text-secondary">(opsional, maks 5 MB)</span></label>
                                <input type="file" name="attachment" class="form-control @error('attachment') is-invalid @enderror" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.png">
                                @if($agenda->attachment)
                                <small class="d-block mt-1"><a target="_blank" href="{{ Storage::url($agenda->attachment) }}">Lihat file saat ini</a></small>
                                @endif
                                @error('attachment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Link <span class="text-secondary">(opsional)</span></label>
                                <input type="url" name="link" value="{{ old('link', $agenda->link) }}" class="form-control @error('link') is-invalid @enderror" placeholder="https://...">
                                <div class="form-text">Berikan tautan terkait kegiatan, misalnya dokumen online atau video.</div>
                                @error('link') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <button class="btn btn-primary mt-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Agenda</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
