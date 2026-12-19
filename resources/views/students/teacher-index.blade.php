@extends('layouts.app')
@section('title','Data Siswa per Kelas')
@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Data Siswa</h1>
        <p class="text-secondary mb-0">Pilih rombel untuk melihat daftar siswa.</p>
    </div>

    <div class="card mb-4">
        <div class="card-body p-4">
            <form class="row g-3 align-items-end" method="get" action="{{ route('guru.students.index') }}">
                <div class="col-md-8">
                    <label class="form-label fw-semibold" for="student-rombel">Rombel</label>
                    <select class="form-select" id="student-rombel" name="rombel" required>
                        <option value="">Pilih kelas</option>
                        <option value="*" @selected($selectedClass === '*')>Semua Rombel</option>
                        @foreach($classes as $class)
                        <option value="{{ $class }}" @selected($selectedClass === $class)>{{ $class }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i>Tampilkan Siswa</button>
                </div>
            </form>
            @if($classes === [])
            <p class="text-secondary mb-0 mt-3">Belum ada data rombel. Data kelas akan muncul setelah data siswa disinkronkan.</p>
            @endif
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
    @endif

    @if($selectedClass !== null)
    @include('students.partials.statistics', ['statistics' => $statistics, 'statisticsScope' => $selectedClassLabel])
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <h2 class="h5 fw-bold mb-0">Siswa {{ $selectedClassLabel }}</h2>
    </div>
    <div class="alert alert-warning">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>File unduhan memuat data pribadi siswa dan keluarga. Jaga kerahasiaannya, gunakan hanya untuk keperluan sekolah, dan jangan membagikannya kepada pihak yang tidak berwenang.
        Jika ada data yang tidak sesuai, hubungi operator sekolah untuk memperbaikinya di Dapodik dengan membawa dokumen yang relevan.
    </div>
    <form class="card card-body mb-3" method="get" action="{{ route('guru.students.download') }}">
        <input type="hidden" name="rombel" value="{{ $selectedClass }}">
        <div class="form-check mb-3">
            <input class="form-check-input" id="student-data-agreement" name="agreement" type="checkbox" value="1" required>
            <label class="form-check-label" for="student-data-agreement">Saya memahami bahwa file berisi data pribadi siswa dan menyetujui untuk menjaga kerahasiaannya.</label>
        </div>
        <div>
            <button class="btn btn-outline-primary" type="submit">
                <i class="fa-solid fa-file-excel me-1"></i>Unduh Excel ({{ $students->total() }} siswa)
            </button>
        </div>
    </form>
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
                        <th>Tempat, Tanggal Lahir</th>
                        <th>No HP</th>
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
                        <td>{{ collect([
                            $student->tempat_lahir,
                            $student->tanggal_lahir
                                ? \Illuminate\Support\Carbon::parse($student->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
                                : null,
                        ])->filter()->implode(', ') ?: '—' }}</td>
                        <td>{{ $student->no_hp ?: '—' }}</td>
                    </tr>
                    @empty
                    <tr><td class="text-center text-secondary py-5" colspan="7">Belum ada siswa pada rombel ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mt-3">
        <small class="text-secondary">Menampilkan {{ $students->firstItem() ?? 0 }}–{{ $students->lastItem() ?? 0 }} dari {{ $students->total() }} siswa</small>
        {{ $students->links() }}
    </div>
    @else
    <div class="alert alert-info"><i class="fa-solid fa-circle-info me-2"></i>Pilih rombel untuk menampilkan daftar siswa.</div>
    @endif
</div>
@endsection
