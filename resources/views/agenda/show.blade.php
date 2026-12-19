@extends('layouts.app')
@section('title', $agenda->title)
@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold mb-0">{{ $agenda->title }}</h1>
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap gap-2 mb-4">
                <span class="badge text-bg-light text-dark">{{ str_replace('_', ' ', ucfirst($agenda->category)) }}</span>
                <span class="badge badge-{{ $agenda->status }}">{{ str_replace('_', ' ', ucfirst($agenda->status)) }}</span>
            </div>
            <dl class="row mb-4">
                <dt class="col-sm-3">Tanggal mulai</dt>
                <dd class="col-sm-9">{{ $agenda->date->translatedFormat('d F Y') }}</dd>
                <dt class="col-sm-3">Tanggal selesai</dt>
                <dd class="col-sm-9">{{ $agenda->date_end ? $agenda->date_end->translatedFormat('d F Y') : '-' }}</dd>
                <dt class="col-sm-3">Waktu</dt>
                <dd class="col-sm-9">{{ substr($agenda->time_start, 0, 5) }}–{{ substr($agenda->time_end, 0, 5) }}</dd>
                <dt class="col-sm-3">Tempat</dt>
                <dd class="col-sm-9">{{ $agenda->location }}</dd>
                <dt class="col-sm-3">Pembuat</dt>
                <dd class="col-sm-9">{{ $agenda->creator->name }}</dd>
            </dl>
            <h2 class="h5 fw-bold">Deskripsi</h2>
            <p class="mb-4">{!! nl2br(e($agenda->description)) !!}</p>
            <div class="d-flex flex-wrap gap-2 mb-4">
                @if($agenda->attachment)
                <a class="btn btn-outline-primary" href="{{ route('agenda.attachment', $agenda) }}" target="_blank" rel="noopener">
                    <i class="fa-solid fa-paperclip me-1"></i>Lihat lampiran
                </a>
                @endif
                @if($agenda->link)
                <a class="btn btn-outline-secondary" href="{{ $agenda->link }}" target="_blank" rel="noopener">
                    <i class="fa-solid fa-link me-1"></i>Buka link
                </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection