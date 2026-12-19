@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h3 fw-bold mb-1">Dashboard {{ auth()->user()->isAdmin()?'Admin':'Guru' }}</h1>
        <p class="text-secondary mb-0">Halo, {{ auth()->user()->name }} · NIP {{ auth()->user()->nip }}</p>
        </div>
        @if(auth()->user()->isAdmin())
        <a href="{{ route('agenda.create') }}" class="btn btn-accent"><i class="fa-solid fa-plus me-1"></i>Tambah Agenda</a>
        @endif
    </div>
    @if($quickMenus->isNotEmpty())<section class="mb-4"><h2 class="h5 fw-bold mb-3"><i class="fa-solid fa-bolt text-warning me-2"></i>Akses Cepat</h2><div class="row g-3">@foreach($quickMenus as $menu)<div class="col-sm-6 col-lg-3"><a class="card h-100 text-decoration-none text-dark" href="{{ route('menu.open', $menu) }}"><div class="card-body"><div class="d-flex align-items-center gap-2"><i class="{{ $menu->icon ?: 'fa-solid fa-link' }} text-primary fs-4"></i><strong>{{ $menu->title }}</strong></div></div></a></div>@endforeach</div></section>@endif @include('partials.filters')
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Agenda</th>
                        <th>Jadwal</th>
                        <th>Pembuat</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($agendas as $agenda)
                    <tr>
                        <td><a class="fw-bold text-decoration-none" href="{{ route('agenda.show', $agenda) }}">{{ $agenda->title }}</a><br>
                        <small class="text-secondary">{{ $agenda->location }} · {{ $agenda->category }}</small>
                        @if($agenda->attachment)
                        <br><a class="small" href="{{ route('agenda.attachment', $agenda) }}" target="_blank" rel="noopener"><i class="fa-solid fa-paperclip me-1"></i>Lihat lampiran</a>
                        @endif
                        </td>
                        <td>{{ $agenda->date->format('d/m/Y') }}<br>
                        <small>{{ substr($agenda->time_start,0,5) }}–{{ substr($agenda->time_end,0,5) }}</small>
                        </td>
                        <td>{{ $agenda->creator->name }}
                        </td>
                        <td><span class="badge badge-{{ $agenda->status }}">{{ str_replace('_',' ',ucfirst($agenda->status)) }}</span>
                        </td>
                        <td class="text-end">
                            @if(auth()->user()->isAdmin() || $agenda->created_by===auth()->id())
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('agenda.edit',$agenda) }}"><i class="fa-solid fa-pen"></i></a>
                        <form class="d-inline" method="post" action="{{ route('agenda.destroy',$agenda) }}">
                            @csrf @method('DELETE')
                            <button onclick="return confirm('Hapus agenda ini?')" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                            @endif
                        </td>
                    </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-secondary">Belum ada agenda.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $agendas->links() }}               
            </div>
        </div>
        @endsection
