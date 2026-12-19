@extends('layouts.app')
@section('title','Login')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold">Masuk ke akun</h1>
                    <p class="text-secondary">Kelola agenda kurikulum sesuai peran Anda.</p>
                    <form method="post" action="{{ route('login.attempt') }}" class="needs-validation" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" required autofocus><div class="invalid-feedback">Email wajib diisi.</div>
                            @error('login')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password/NIP</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                            <div class="invalid-feedback">Password minimal 8 karakter.</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label d-block">Masuk sebagai</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="role" value="guru" id="guru" checked>
                                <label class="form-check-label" for="guru">Guru</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="role" value="admin" id="admin">
                                <label class="form-check-label" for="admin">Admin</label>
                            </div>
                        </div>
                        <button class="btn btn-primary w-100 py-2">Login <i class="fa-solid fa-arrow-right-to-bracket ms-1"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
