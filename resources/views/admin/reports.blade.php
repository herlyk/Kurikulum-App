@extends('layouts.app')
@section('title', 'Laporan Kegiatan')
@section('content')
<div class="container py-4 report-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 report-controls">
        <div>
            <h1 class="h3 fw-bold mb-1">Laporan Kegiatan Terlaksana</h1>
            <p class="text-secondary mb-0">Agenda, ketercapaian, dokumen guru, dan berita acara kegiatan.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Cetak / Simpan PDF</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.reports') }}">Semester ini</a>
        </div>
    </div>

    <form method="get" action="{{ route('admin.reports') }}" class="card mb-4 report-controls">
        <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Filter laporan</h2>
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="date_from">Tanggal awal</label>
                    <input class="form-control" type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="date_to">Tanggal akhir</label>
                    <input class="form-control" type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="agenda_id">Kegiatan</label>
                    <select class="form-select" id="agenda_id" name="agenda_id">
                        <option value="">Semua kegiatan</option>
                        @foreach($agendaOptions as $agendaOption)
                        <option value="{{ $agendaOption->id }}" @selected(($filters['agenda_id'] ?? '') == $agendaOption->id)>{{ $agendaOption->date->format('d/m/Y') }} · {{ $agendaOption->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1">Terapkan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.reports', ['date_from' => '', 'date_to' => '']) }}" title="Semua tanggal"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </div>
            <div class="form-text mt-2">Tampilan awal mencakup {{ $semesterStart->month === 1 ? 'semester genap (Januari-Juni)' : 'semester ganjil (Juli-Desember)' }} {{ $semesterStart->year }} ({{ $semesterStart->format('d/m/Y') }}-{{ $semesterEnd->format('d/m/Y') }}). Memilih satu kegiatan akan mengabaikan filter tanggal. Kosongkan kedua tanggal untuk semua periode.</div>
        </div>
    </form>

    <article class="card report-document">
        <div class="card-body p-4 p-lg-5">
            <header class="text-center mb-4">
                <img src="{{ asset('kop.png') }}" alt="Kop surat sekolah" class="letterhead">
                <h2 class="h4 fw-bold mt-4 mb-1">LAPORAN KEGIATAN KURIKULUM</h2>
                <!-- <p class="mb-0">SMK Negeri 4 Kendal</p> -->
                <p class="text-secondary mb-0">
                    Periode:
                    @if(filled($filters['agenda_id'] ?? null) && $agendas->isNotEmpty())
                        Kegiatan: {{ $agendas->first()->title }} ({{ $agendas->first()->date->locale('id')->translatedFormat('d F Y') }}@if($agendas->first()->date_end && !$agendas->first()->date_end->isSameDay($agendas->first()->date))-{{ $agendas->first()->date_end->format('d/m/Y') }}@endif)
                    @elseif(filled($filters['date_from'] ?? null) || filled($filters['date_to'] ?? null))
                        {{ filled($filters['date_from'] ?? null) ? \Carbon\Carbon::parse($filters['date_from'])->locale('id')->translatedFormat('d F Y') : 'awal kegiatan' }}
                        s.d.
                        {{ filled($filters['date_to'] ?? null) ? \Carbon\Carbon::parse($filters['date_to'])->locale('id')->translatedFormat('d F Y') : 'akhir kegiatan' }}
                    @else
                        seluruh tanggal
                    @endif
                </p>
            </header>

            <section class="row g-3 mb-4 summary-cards" aria-label="Ringkasan ketercapaian">
                <div class="col-6 col-lg-3"><div class="summary-box"><span>Total agenda</span><strong>{{ $agendas->count() }}</strong></div></div>
                <div class="col-6 col-lg-3"><div class="summary-box"><span>Terlaksana</span><strong>{{ $completedAgendas->count() }}</strong></div></div>
                <div class="col-6 col-lg-3"><div class="summary-box"><span>Ketercapaian status</span><strong>{{ $completionRate }}%</strong></div></div>
                <div class="col-6 col-lg-3"><div class="summary-box"><span>Dokumen guru</span><strong>{{ $agendas->sum(fn ($agenda) => $agenda->documents->count()) + $unlinkedDocuments->count() }}</strong></div></div>
            </section>
            <!-- <p class="small text-secondary mb-4">Ketercapaian dihitung dari agenda berstatus selesai dibanding seluruh agenda dalam filter. Status selesai menunjukkan waktu kegiatan telah terlewati; agenda saat ini belum memiliki isian realisasi/target terukur.</p> -->

            <section class="mb-4">
                <h3 class="h5 fw-bold border-bottom pb-2">Ringkasan agenda dalam periode</h3>
                @if($agendas->isEmpty())
                <p class="text-secondary">Tidak ada agenda pada filter yang dipilih.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light"><tr><th>Tanggal</th><th>Kegiatan</th><th>Waktu / Tempat</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($agendas as $agenda)
                            <tr>
                                <td>{{ $agenda->date->format('d/m/Y') }}@if($agenda->date_end && !$agenda->date_end->isSameDay($agenda->date))<br>s.d. {{ $agenda->date_end->format('d/m/Y') }}@endif</td>
                                <td>{{ $agenda->title }}<br><small>{{ str_replace('_', ' ', ucfirst($agenda->category)) }}</small></td>
                                <td>{{ substr($agenda->time_start, 0, 5) }}-{{ substr($agenda->time_end, 0, 5) }}<br>{{ $agenda->location }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($agenda->status)) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </section>

            <!-- <section>
                <h3 class="h5 fw-bold border-bottom pb-2">Rincian kegiatan terlaksana</h3>
                @forelse($completedAgendas as $index => $agenda)
                <article class="activity-detail">
                    <h4 class="h6 fw-bold">{{ $index + 1 }}. {{ $agenda->title }}</h4>
                    <dl class="row mb-2">
                        <dt class="col-sm-3">Tanggal dan waktu</dt>
                        <dd class="col-sm-9">{{ $agenda->date->format('d/m/Y') }}@if($agenda->date_end && !$agenda->date_end->isSameDay($agenda->date)) s.d. {{ $agenda->date_end->format('d/m/Y') }}@endif, {{ substr($agenda->time_start, 0, 5) }}-{{ substr($agenda->time_end, 0, 5) }}</dd>
                        <dt class="col-sm-3">Kategori / tempat</dt><dd class="col-sm-9">{{ str_replace('_', ' ', ucfirst($agenda->category)) }} / {{ $agenda->location }}</dd>
                        <dt class="col-sm-3">Ketercapaian</dt><dd class="col-sm-9">Terlaksana (status agenda: {{ str_replace('_', ' ', $agenda->status) }})</dd>
                        <dt class="col-sm-3">Uraian kegiatan</dt><dd class="col-sm-9">{!! nl2br(e($agenda->description)) !!}</dd>
                        <dt class="col-sm-3">Penanggung jawab agenda</dt><dd class="col-sm-9">{{ $agenda->creator?->name ?? '-' }}</dd>
                        @if($agenda->link)
                        <dt class="col-sm-3">Tautan kegiatan</dt><dd class="col-sm-9"><a href="{{ $agenda->link }}" target="_blank" rel="noopener">{{ $agenda->link }}</a></dd>
                        @endif
                        @if($agenda->attachment)
                        <dt class="col-sm-3">Lampiran agenda</dt><dd class="col-sm-9"><a href="{{ route('agenda.attachment', $agenda) }}">{{ basename($agenda->attachment) }}</a></dd>
                        @endif
                    </dl>
                    <h5 class="small fw-bold mt-3">Dokumen yang dikirim guru</h5>
                    @if($agenda->documents->isEmpty())
                    <p class="small text-secondary">Belum ada dokumen guru yang ditautkan ke kegiatan ini.</p>
                    @else
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle">
                            <thead class="table-light"><tr><th>Dokumen</th><th>Guru pengirim</th><th>Menu</th><th>Waktu kirim</th></tr></thead>
                            <tbody>
                                @foreach($agenda->documents as $document)
                                <tr>
                                    <td>
                                        @if($document->content_type === 'link')
                                        <a href="{{ $document->url }}" target="_blank" rel="noopener">{{ $document->title }}</a>
                                        @else
                                        <a href="{{ route('menu-documents.download', [$document->menu, $document]) }}">{{ $document->title }}</a>
                                        @endif
                                        @if($document->original_name)<br><small>{{ $document->original_name }}</small>@endif
                                    </td>
                                    <td>{{ $document->uploader?->name ?? '-' }}@if($document->uploader?->nip)<br><small>NIP {{ $document->uploader->nip }}</small>@endif</td>
                                    <td>{{ $document->menu?->title ?? '-' }}</td>
                                    <td>{{ $document->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif

                    <h5 class="small fw-bold mt-3">Berita acara kegiatan</h5>
                    @if($agenda->examRecords->isEmpty())
                    <p class="small text-secondary">Belum ada berita acara yang ditautkan ke kegiatan ini.</p>
                    @else
                        @foreach($agenda->examRecords as $record)
                        <div class="minutes-summary border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong>{{ $record->menu?->title ?? 'Berita Acara' }} - {{ $record->exam_date->format('d/m/Y') }}</strong>
                                <span>{{ $record->supervisor2_signed_at ? 'Disahkan' : 'Menunggu pengesahan' }}</span>
                            </div>
                            <dl class="row small mt-2 mb-0">
                                <dt class="col-sm-3">Mata pelajaran / ruang</dt><dd class="col-sm-9">{{ $record->subject ?: '-' }} / {{ $record->room }}</dd>
                                <dt class="col-sm-3">Waktu</dt><dd class="col-sm-9">{{ substr($record->start_time, 0, 5) }}-{{ substr($record->end_time, 0, 5) }}</dd>
                                <dt class="col-sm-3">Kehadiran</dt><dd class="col-sm-9">{{ $record->present_count }} hadir dari {{ $record->expected_participants }} peserta; {{ $record->absent_count }} tidak hadir. {{ $record->absent_names }}</dd>
                                <dt class="col-sm-3">Catatan</dt><dd class="col-sm-9">{{ $record->test_notes ?: '-' }}</dd>
                                <dt class="col-sm-3">Pengawas 1</dt><dd class="col-sm-9">{{ $record->supervisor1_name }} (NIP {{ $record->supervisor1_nip }})</dd>
                                <dt class="col-sm-3">Pengawas 2</dt><dd class="col-sm-9">{{ $record->supervisor2_name }} (NIP {{ $record->supervisor2_nip }})</dd>
                                @if($record->supervisor2_signed_at)
                                <dt class="col-sm-3">Pengesahan</dt><dd class="col-sm-9">Ditandatangani {{ $record->supervisor2_signed_at->format('d/m/Y H:i') }}</dd>
                                @endif
                            </dl>
                            <div class="d-flex gap-4 mt-2">
                                @if($record->supervisor1_signature_path)
                                <div class="small">Tanda tangan Pengawas 1<br><img class="minutes-signature" src="{{ route('exam-records.signature', [$record, 1]) }}" alt="Tanda tangan {{ $record->supervisor1_name }}"></div>
                                @endif
                                @if($record->supervisor2_signature_path)
                                <div class="small">Tanda tangan Pengawas 2<br><img class="minutes-signature" src="{{ route('exam-records.signature', [$record, 2]) }}" alt="Tanda tangan {{ $record->supervisor2_name }}"></div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    @endif
                </article>
                @empty
                <p class="text-secondary">Tidak ada agenda berstatus terlaksana pada filter yang dipilih.</p>
                @endforelse
            </section> -->

            <!-- @if($unlinkedDocuments->isNotEmpty())
            <section class="mt-4">
                <h3 class="h5 fw-bold border-bottom pb-2">Dokumen guru yang belum dikaitkan ke agenda</h3>
                <p class="small text-secondary">Dokumen lama ditampilkan terpisah karena belum memiliki hubungan kegiatan. Admin dapat mengaitkannya melalui menu dokumen.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light"><tr><th>Dokumen</th><th>Guru pengirim</th><th>Menu</th><th>Waktu kirim</th></tr></thead>
                        <tbody>
                            @foreach($unlinkedDocuments as $document)
                            <tr>
                                <td>
                                    @if($document->content_type === 'link')
                                    <a href="{{ $document->url }}" target="_blank" rel="noopener">{{ $document->title }}</a>
                                    @else
                                    <a href="{{ route('menu-documents.download', [$document->menu, $document]) }}">{{ $document->title }}</a>
                                    @endif
                                    @if($document->original_name)<br><small>{{ $document->original_name }}</small>@endif
                                </td>
                                <td>{{ $document->uploader?->name ?? '-' }}@if($document->uploader?->nip)<br><small>NIP {{ $document->uploader->nip }}</small>@endif</td>
                                <td>{{ $document->menu?->title ?? '-' }}</td>
                                <td>{{ $document->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            @endif -->

            <!-- @if($unlinkedExamRecords->isNotEmpty())
            <section class="mt-4">
                <h3 class="h5 fw-bold border-bottom pb-2">Berita acara yang belum dikaitkan ke agenda</h3>
                <p class="small text-secondary">Berita acara lama ditampilkan terpisah karena belum memiliki hubungan kegiatan.</p>
                @foreach($unlinkedExamRecords as $record)
                <div class="minutes-summary border rounded p-3 mb-2">
                    <strong>{{ $record->menu?->title ?? 'Berita Acara' }} - {{ $record->exam_date->format('d/m/Y') }}</strong>
                    <span class="ms-2">{{ $record->supervisor2_signed_at ? 'Disahkan' : 'Menunggu pengesahan' }}</span>
                    <dl class="row small mt-2 mb-0">
                        <dt class="col-sm-3">Mata pelajaran / ruang</dt><dd class="col-sm-9">{{ $record->subject ?: '-' }} / {{ $record->room }}</dd>
                        <dt class="col-sm-3">Waktu</dt><dd class="col-sm-9">{{ substr($record->start_time, 0, 5) }}-{{ substr($record->end_time, 0, 5) }}</dd>
                        <dt class="col-sm-3">Kehadiran</dt><dd class="col-sm-9">{{ $record->present_count }} hadir dari {{ $record->expected_participants }} peserta; {{ $record->absent_count }} tidak hadir. {{ $record->absent_names }}</dd>
                        <dt class="col-sm-3">Catatan</dt><dd class="col-sm-9">{{ $record->test_notes ?: '-' }}</dd>
                        <dt class="col-sm-3">Pengawas 1</dt><dd class="col-sm-9">{{ $record->supervisor1_name }} (NIP {{ $record->supervisor1_nip }})</dd>
                        <dt class="col-sm-3">Pengawas 2</dt><dd class="col-sm-9">{{ $record->supervisor2_name }} (NIP {{ $record->supervisor2_nip }})</dd>
                    </dl>
                    <div class="d-flex gap-4 mt-2">
                        @if($record->supervisor1_signature_path)
                        <div class="small">Tanda tangan Pengawas 1<br><img class="minutes-signature" src="{{ route('exam-records.signature', [$record, 1]) }}" alt="Tanda tangan {{ $record->supervisor1_name }}"></div>
                        @endif
                        @if($record->supervisor2_signature_path)
                        <div class="small">Tanda tangan Pengawas 2<br><img class="minutes-signature" src="{{ route('exam-records.signature', [$record, 2]) }}" alt="Tanda tangan {{ $record->supervisor2_name }}"></div>
                        @endif
                    </div>
                </div>
                @endforeach
            </section>
            @endif -->

            <footer class="signature-block mt-5">
                <div class="row text-center g-4">
                    <div class="col-6"></div>
                    <div class="col-6">Kendal, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                </div>
                <div class="row text-center g-4">
                    <div class="col-6">
                        <div>Kepala Sekolah</div>
                        <div class="signature-space"></div>
                        <strong><u>Arif Ediyanto, S.Pd., M.Pd.</u></strong>
                        <div>NIP 197803072008011002</div>
                    </div>
                    <div class="col-6">
                        <div>Wakil Kepala Sekolah Bidang Kurikulum</div>
                        <div class="signature-space"></div>
                        <strong><u>Herli Kusuma Pradana, S.Pd.</u></strong>
                        <div>NIP 198608152022211007</div>
                    </div>
                </div>
            </footer>
        </div>
    </article>
</div>
<style>
    .letterhead { display: block; width: 100%; max-height: 155px; object-fit: contain; }
    .summary-box { border: 1px solid #dce1ea; border-radius: .5rem; padding: .8rem; height: 100%; }
    .summary-box span, .summary-box strong { display: block; }
    .summary-box span { color: #64748b; font-size: .8rem; }
    .summary-box strong { font-size: 1.35rem; }
    .activity-detail { border-bottom: 1px solid #aeb8c7; padding: 1rem 0 1.25rem; break-inside: avoid; }
    .signature-space { height: 75px; }
    .minutes-signature { max-width: 150px; height: 50px; object-fit: contain; }
    @media print {
        body { background: #fff !important; padding: 0 !important; }
        nav, .site-footer, .report-controls { display: none !important; }
        .report-page { max-width: none !important; padding: 0 !important; }
        .report-document { border: 0 !important; box-shadow: none !important; }
        .report-document > .card-body { padding: 0 !important; }
        .activity-detail { break-inside: auto; }
        .activity-detail h4, .minutes-summary { break-inside: avoid; }
        .table-responsive { overflow: visible !important; }
        .table { font-size: 9pt; }
    }
</style>
@endsection
