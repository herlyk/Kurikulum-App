<section class="mb-4" aria-labelledby="student-statistics-title">
    <h2 id="student-statistics-title" class="h5 fw-bold mb-3">Statistik Siswa — {{ $statisticsScope }}</h2>
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="small text-secondary mb-1">Jumlah Siswa</p>
                <div class="h3 fw-bold mb-0" data-stat="total">{{ $statistics['total'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="small text-secondary mb-1">Laki-laki</p>
                <div class="h3 fw-bold mb-0" data-stat="male">{{ $statistics['genders']['Laki-laki'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="small text-secondary mb-1">Perempuan</p>
                <div class="h3 fw-bold mb-0" data-stat="female">{{ $statistics['genders']['Perempuan'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100"><div class="card-body">
                <p class="small text-secondary mb-1">Lainnya/Belum diisi</p>
                <div class="h3 fw-bold mb-0" data-stat="other-gender">{{ $statistics['genders']['Lainnya/Belum diisi'] }}</div>
            </div></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <h3 class="h6 fw-bold mb-3">Jumlah Siswa per Agama</h3>
            @if($statistics['religions'] === [])
            <p class="small text-secondary mb-0">Belum ada data agama.</p>
            @else
            <div class="d-flex flex-wrap gap-2">
                @foreach($statistics['religions'] as $religion => $count)
                <span class="badge rounded-pill text-bg-light border px-3 py-2">{{ $religion }}: {{ $count }}</span>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</section>
