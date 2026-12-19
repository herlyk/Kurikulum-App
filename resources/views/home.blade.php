@extends('layouts.app')
@section('title','Kurikulum SMK Negeri 4 Kendal')
@section('content')
<section class="hero py-5 mb-5">
    <div class="container py-3">
        <p class="text-uppercase mb-2 opacity-75">Selamat Datang di Aplikasi Kurikulum</p>
        <h1 class="display-6 fw-bold">SMK Negeri 4 Kendal</h1>
        <p class="mb-0">Aplikasi untuk mengelola kegiatan akademik sekolah dan dokumen Kurikulum.</p>
    </div>
</section>
<div class="container">
    <h2 class="h4 mb-3">Agenda Terbaru</h2>
    @include('partials.filters')
    <div class="row g-4">
        @forelse($agendas as $agenda)
        <div class="col-md-6 col-lg-4">
            <article class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="badge text-bg-light text-dark">{{ str_replace('_',' ',ucfirst($agenda->category)) }}</span>
                        <span class="badge badge-{{ $agenda->status }}">{{ str_replace('_',' ',ucfirst($agenda->status)) }}</span>
                    </div>
                    <h3 class="h5 fw-bold mt-3"><a class="text-decoration-none" href="{{ route('agenda.show', $agenda) }}">{{ $agenda->title }}</a></h3>
                    <p class="agenda-date mb-2">
                        <i class="fa-regular fa-calendar me-1"></i>{{ $agenda->date->translatedFormat('d F Y') }}
                    </p>
                    <p class="small mb-1">
                        <i class="fa-regular fa-clock me-2 text-primary"></i>{{ substr($agenda->time_start,0,5) }}–{{ substr($agenda->time_end,0,5) }}
                    </p>
                    <p class="small mb-3">
                        <i class="fa-solid fa-location-dot me-2 text-danger"></i>{{ $agenda->location }}
                    </p>
                    <p class="text-secondary small mb-0">{{ \Illuminate\Support\Str::limit($agenda->description,120) }}
                    </p>
                    @if($agenda->attachment)
                    <a class="btn btn-sm btn-outline-primary mt-3" href="{{ route('agenda.attachment', $agenda) }}" target="_blank" rel="noopener">
                        <i class="fa-solid fa-paperclip me-1"></i>Lihat lampiran
                    </a>
                    @endif
                </div>
            </article>
        </div>
        @empty
            <p class="text-center text-secondary py-5">Agenda tidak ditemukan.</p>
        @endforelse
    </div>
    <div class="mt-4">
        {{ $agendas->links() }}
    </div>
</div>
@endsection
