@extends('layouts.app')
@section('title','Manajemen Guru')
@section('content')
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 fw-bold">Tambah Guru</h1>
                    <form method="post" action="{{ route('admin.teachers.store') }}">
                        @csrf
                        <input class="form-control mb-2" name="name" placeholder="Nama" required>
                        <input class="form-control mb-2" name="nip" placeholder="NIP" required>
                        <input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
                        <input class="form-control mb-2" type="password" name="password" placeholder="Password (min. 8)" required minlength="8">
                        <input class="form-control mb-3" type="password" name="password_confirmation" placeholder="Konfirmasi password" required>
                        <button class="btn btn-primary w-100">Tambah Akun</button>
                    </form>
                </div>
            </div>
            <div class="card mt-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold">Import dari Excel</h2>
                    <p class="small text-secondary">Gunakan header: <code>name</code>, <code>nip</code>, <code>email</code>, <code>password</code>. Password minimal 8 karakter.</p>
                    <form method="post" action="{{ route('admin.teachers.import') }}" enctype="multipart/form-data">
                        @csrf
                        <input class="form-control mb-3" type="file" name="file" accept=".xlsx,.xls" required>
                        <button class="btn btn-outline-primary w-100"><i class="fa-solid fa-file-import me-1"></i>Import Guru</button>
                    </form>
                    @if($errors->has('file'))
                    <div class="alert alert-danger mt-3 mb-0 small">
                        @foreach($errors->get('file') as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
    <div class="col-lg-8">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <h1 class="h3 fw-bold mb-0">Daftar Guru</h1>
            <form class="d-flex gap-2" method="get" action="{{ route('admin.teachers') }}">
                <label class="visually-hidden" for="teacher-search">Cari nama guru</label>
                <input id="teacher-search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama guru..." type="search">
                <button class="btn btn-primary text-nowrap" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i>Cari</button>
                @if($search !== '')
                <a class="btn btn-outline-secondary" href="{{ route('admin.teachers') }}" title="Hapus pencarian" aria-label="Hapus pencarian"><i class="fa-solid fa-xmark"></i></a>
                @endif
            </form>
        </div>
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>NIP</th>
                            <th>Email</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($teachers as $teacher)
                        <tr>
                            <td>{{ $teacher->name }}</td>
                            <td>{{ $teacher->nip }}</td>
                            <td>{{ $teacher->email }}</td>
                            <td class="text-nowrap">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit{{ $teacher->id }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#pw{{ $teacher->id }}">Sandi</button>
                                <form class="d-inline" method="post" action="{{ route('admin.teachers.destroy',$teacher) }}">
                                    @csrf @method('DELETE')
                                    <button onclick="return confirm('Hapus akun guru?')" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mt-3">
            <small class="text-secondary">Menampilkan {{ $teachers->firstItem() ?? 0 }}–{{ $teachers->lastItem() ?? 0 }} dari {{ $teachers->total() }} guru</small>
            {{ $teachers->links() }}
        </div>
    </div>
</div>
@foreach($teachers as $teacher)
<div class="modal fade" id="edit{{ $teacher->id }}" tabindex="-1" aria-labelledby="editLabel{{ $teacher->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="{{ route('admin.teachers.update',$teacher) }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="editLabel{{ $teacher->id }}">Edit Guru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input class="form-control mb-2" name="name" value="{{ $teacher->name }}" required>
                    <input class="form-control mb-2" name="nip" value="{{ $teacher->nip }}" required>
                    <input class="form-control" type="email" name="email" value="{{ $teacher->email }}" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="pw{{ $teacher->id }}" tabindex="-1" aria-labelledby="pwLabel{{ $teacher->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="{{ route('admin.teachers.password',$teacher) }}">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="pwLabel{{ $teacher->id }}">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input class="form-control mb-2" type="password" name="password" placeholder="Password baru" required minlength="8">
                    <input class="form-control" type="password" name="password_confirmation" placeholder="Konfirmasi password" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
</div>
@endsection
