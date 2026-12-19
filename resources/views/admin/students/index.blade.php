@extends('layouts.app')
@section('title','Manajemen Siswa')
@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Data Siswa</h1>
            <p class="text-secondary mb-0">Kelola data siswa dan sinkronkan hasil ekspor dari Dapodik.</p>
        </div>
        <a class="btn btn-primary text-nowrap" href="{{ route('admin.students.create') }}">
            <i class="fa-solid fa-user-plus me-1"></i>Tambah Siswa
        </a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger">
        <strong>Data belum dapat diproses:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-lg">
                    <h2 class="h5 fw-bold mb-1"><i class="fa-solid fa-rotate me-2 text-primary"></i>Sinkronisasi Dapodik</h2>
                    <p class="small text-secondary mb-0">Unggah berkas Excel hasil ekspor data peserta didik dari Dapodik (.xlsx atau .xls). Data dicocokkan berdasarkan NISN/NIPD; siswa yang tidak ada di berkas tidak dihapus.</p>
                </div>
                <div class="col-lg-5">
                    <a class="btn btn-outline-secondary w-100 mb-2" href="{{ route('admin.students.template') }}">
                        <i class="fa-solid fa-download me-1"></i>Unduh Template Excel
                    </a>
                    <form id="student-sync-form" class="d-flex flex-column flex-sm-row gap-2" method="post" action="{{ route('admin.students.sync') }}" enctype="multipart/form-data">
                        @csrf
                        <input class="form-control" type="file" name="file" accept=".xlsx,.xls" aria-label="Berkas ekspor Dapodik" required>
                        <button id="student-sync-submit" class="btn btn-outline-primary text-nowrap" type="submit">
                            Sinkronkan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('students.partials.statistics', ['statistics' => $statistics, 'statisticsScope' => $statisticsScope])

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar Siswa</h2>
        <form class="row g-2" method="get" action="{{ route('admin.students.index') }}">
            <div class="col-sm-5">
                <label class="visually-hidden" for="student-search">Cari nama, NIPD, atau NISN</label>
                <input id="student-search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, NIPD, NISN..." type="search">
            </div>
            <div class="col-sm-4">
                <label class="visually-hidden" for="student-rombel">Filter rombel</label>
                <select id="student-rombel" class="form-select" name="rombel">
                    <option value="*" @selected($selectedClass === '*')>Semua Rombel</option>
                    @foreach($classes as $class)
                    <option value="{{ $class }}" @selected($selectedClass === $class)>{{ $class }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3 d-flex gap-2">
                <button class="btn btn-primary text-nowrap" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i>Filter</button>
                @if($search !== '' || $selectedClass !== '*')
                <a class="btn btn-outline-secondary" href="{{ route('admin.students.index') }}" title="Hapus filter" aria-label="Hapus filter"><i class="fa-solid fa-xmark"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>NIPD</th>
                        <th>NISN</th>
                        <th>Jenis Kelamin</th>
                        <th>Rombel</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                    <tr>
                        <td>{{ $students->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $student->nama }}</td>
                        <td>{{ $student->nipd ?: '—' }}</td>
                        <td>{{ $student->nisn ?: '—' }}</td>
                        <td>{{ $student->jenis_kelamin ?: '—' }}</td>
                        <td>{{ $student->rombel_saat_ini ?: '—' }}</td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.students.edit',$student) }}" aria-label="Edit {{ $student->nama }}"><i class="fa-solid fa-pen"></i></a>
                            <form class="d-inline" method="post" action="{{ route('admin.students.destroy',$student) }}">
                                @csrf @method('DELETE')
                                <button onclick="return confirm('Hapus data siswa?')" class="btn btn-sm btn-outline-danger" aria-label="Hapus {{ $student->nama }}"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td class="text-center text-secondary py-5" colspan="7">Belum ada data siswa. Tambahkan siswa atau sinkronkan berkas ekspor Dapodik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mt-3">
        <small class="text-secondary">Menampilkan {{ $students->firstItem() ?? 0 }}–{{ $students->lastItem() ?? 0 }} dari {{ $students->total() }} siswa</small>
        {{ $students->links() }}
    </div>
</div>
<div id="student-sync-loading" class="student-sync-overlay" role="dialog" aria-modal="true" aria-labelledby="student-sync-loading-title" aria-live="polite" hidden>
    <div class="student-sync-loading-card text-center">
        <span class="spinner-border text-primary mb-3" role="status" aria-hidden="true"></span>
        <h2 id="student-sync-loading-title" class="h5 fw-bold">Sinkronisasi data siswa sedang berlangsung</h2>
        <p class="text-secondary mb-0">Berkas Dapodik sedang diproses. Mohon tunggu dan jangan tutup halaman ini.</p>
    </div>
</div>
<style>
    .student-sync-overlay{position:fixed;inset:0;z-index:2000;display:grid;place-items:center;padding:1rem;background:#11182780}
    .student-sync-overlay[hidden]{display:none}
    .student-sync-loading-card{width:min(100%,26rem);padding:2rem;border-radius:1rem;background:#fff;box-shadow:0 1rem 3rem #0003}
</style>
<script>
    document.getElementById('student-sync-form').addEventListener('submit', function (event) {
        if (!window.confirm('Sinkronkan data dari berkas Dapodik? Data siswa yang cocok akan diperbarui.')) {
            event.preventDefault();
            return;
        }

        document.getElementById('student-sync-loading').hidden = false;
        document.getElementById('student-sync-submit').disabled = true;
    });
</script>
@endsection
