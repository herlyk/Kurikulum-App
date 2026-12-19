@extends('layouts.app')
@section('title','Profil')
@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Profil</h1>
        <p class="text-secondary mb-0">Perbarui data akun dan password Anda.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body p-4">
                    <form method="post" action="{{ route('profile.update') }}" class="needs-validation" novalidate>
                        @csrf
                        @method('PUT')
                        <h2 class="h5 fw-bold mb-4">Data akun</h2>
                        <div class="mb-3">
                            <label for="name" class="form-label">Username</label>
                            <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', auth()->user()->name) }}" maxlength="100" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="nip" class="form-label">NIP</label>
                            <input id="nip" name="nip" type="text" class="form-control @error('nip') is-invalid @enderror" value="{{ old('nip', auth()->user()->nip) }}" maxlength="20" required>
                            @error('nip')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', auth()->user()->email) }}" maxlength="100" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <h2 class="h5 fw-bold mb-1">Ganti password</h2>
                        <p class="small text-secondary mb-3">Kosongkan bagian ini jika password tidak ingin diubah.</p>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Password saat ini</label>
                            <input id="current_password" name="current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password baru</label>
                                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Konfirmasi password</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan perubahan</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card bg-light border-0">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <i class="fa-solid fa-circle-user text-primary fs-1"></i>
                        <div><strong class="d-block">{{ auth()->user()->name }}</strong><span class="text-secondary">{{ ucfirst(auth()->user()->role) }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection