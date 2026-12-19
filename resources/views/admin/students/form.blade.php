@extends('layouts.app')
@section('title', $student->exists ? 'Edit Data Siswa' : 'Tambah Siswa')
@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $student->exists ? 'Edit Data Siswa' : 'Tambah Siswa' }}</h1>
            <p class="text-secondary mb-0">Lengkapi data sesuai informasi peserta didik.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.students.index') }}"><i class="fa-solid fa-arrow-left me-1"></i>Kembali</a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger">
        <strong>Periksa kembali data berikut:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    <form method="post" action="{{ $student->exists ? route('admin.students.update',$student) : route('admin.students.store') }}">
        @csrf
        @if($student->exists) @method('PUT') @endif
        @foreach($groups as $group => $fields)
        <section class="card mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">{{ $group }}</h2>
                <div class="row g-3">
                    @foreach($fields as $field => $definition)
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label" for="{{ $field }}">{{ $definition['label'] }}@if($field === 'nama') <span class="text-danger">*</span>@endif</label>
                        <input
                            class="form-control @error($field) is-invalid @enderror"
                            id="{{ $field }}"
                            name="{{ $field }}"
                            type="{{ $definition['type'] }}"
                            value="{{ old($field, $student->{$field}) }}"
                            @if($field === 'nama') required @endif
                            @if($field === 'email') maxlength="255" @endif
                        >
                        @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endforeach
        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
            <a class="btn btn-light" href="{{ route('admin.students.index') }}">Batal</a>
            <button class="btn btn-primary px-4" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Data</button>
        </div>
        <p class="small text-secondary mt-3">Nama wajib diisi. Isi NISN atau NIPD sebagai identitas untuk sinkronisasi Dapodik.</p>
    </form>
</div>
@endsection
