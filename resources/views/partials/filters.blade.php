<form class="row g-2 mb-4" method="get">
    <div class="col-md-4">
        <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari judul agenda...">
    </div>
    <div class="col-6 col-md-2">
        <select name="month" class="form-select">
            <option value="">Semua bulan</option>
            @foreach(range(1,12) as $m)
            <option value="{{ $m }}" @selected(request('month')==$m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <option value="akan_datang">Akan Datang</option>
            <option value="berlangsung">Berlangsung</option>
            <option value="selesai">Selesai</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="category" class="form-select">
            <option value="">Semua kategori</option>
            @foreach(['akademik'=>'Akademik','eskul'=>'Ekstrakurikuler','rapat'=>'Rapat','kegiatan_khusus'=>'Kegiatan Khusus','lainnya'=>'Lainnya'] as $key=>$label)
                <option value="{{ $key }}" @selected(request('category')===$key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary w-100">
            <i class="fa-solid fa-filter me-1"></i>Filter
        </button>
    </div>
</form>
