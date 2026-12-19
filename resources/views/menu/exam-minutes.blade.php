@extends('layouts.app')
@section('title', $menu->title)
@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="text-secondary mb-1">Berita acara ujian</p>
            <h1 class="h3 fw-bold mb-0">{{ $menu->title }}</h1>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Kembali</a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    @if(!auth()->user()->isAdmin())
    <div class="card mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Buat berita acara</h2>
            <form method="post" action="{{ route('exam-records.store', $menu) }}" class="row g-3">
                @csrf
                <div class="col-md-12">
                    <label class="form-label" for="agenda_id">Kegiatan terkait <span class="text-secondary">(opsional)</span></label>
                    <select id="agenda_id" name="agenda_id" class="form-select">
                        <option value="">Tidak dikaitkan</option>
                        @foreach($agendas as $agenda)
                        <option value="{{ $agenda->id }}" @selected(old('agenda_id') == $agenda->id)>{{ $agenda->date->format('d/m/Y') }} · {{ $agenda->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="exam_date">Tanggal</label>
                    <input id="exam_date" type="date" name="exam_date" class="form-control" value="{{ old('exam_date') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="start_time">Jam mulai</label>
                    <input id="start_time" type="time" name="start_time" class="form-control" value="{{ old('start_time') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="end_time">Jam selesai</label>
                    <input id="end_time" type="time" name="end_time" class="form-control" value="{{ old('end_time') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="subject">Mata Pelajaran</label>
                    <input id="subject" name="subject" class="form-control" value="{{ old('subject') }}" maxlength="150" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="room">Ruang</label>
                    <input id="room" name="room" class="form-control" value="{{ old('room') }}" maxlength="100" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="expected_participants">Jumlah peserta seharusnya</label>
                    <input id="expected_participants" type="number" min="0" name="expected_participants" class="form-control" value="{{ old('expected_participants') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="present_count">Jumlah hadir</label>
                    <input id="present_count" type="number" min="0" name="present_count" class="form-control" value="{{ old('present_count') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="absent_count">Jumlah tidak hadir</label>
                    <input id="absent_count" type="number" min="0" name="absent_count" class="form-control" value="{{ old('absent_count') }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="absent_names">Nama yang tidak hadir <span class="text-secondary">(jika ada)</span></label>
                    <textarea id="absent_names" name="absent_names" class="form-control" rows="2" maxlength="5000">{{ old('absent_names') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="test_notes">Catatan selama tes</label>
                    <textarea id="test_notes" name="test_notes" class="form-control" rows="3" maxlength="5000">{{ old('test_notes') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pengawas 1</label>
                    <input class="form-control" value="{{ auth()->user()->name }} — NIP {{ auth()->user()->nip }}" readonly>
                    <div class="form-text">Diisi otomatis dari akun yang sedang login.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="supervisor2_user_id">Pengawas 2</label>
                    <select id="supervisor2_user_id" name="supervisor2_user_id" class="form-select" required>
                        <option value="">Pilih pengawas kedua</option>
                        @foreach($teachers->where('id', '!=', auth()->id()) as $teacher)
                        <option value="{{ $teacher->id }}" @selected(old('supervisor2_user_id') == $teacher->id)>{{ $teacher->name }} — NIP {{ $teacher->nip }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Pengawas kedua harus login untuk memeriksa dan menandatangani berita acara.</div>
                </div>
                <div class="col-12">
                    <label class="form-label">Tanda tangan digital Pengawas 1</label>
                    <div class="signature-pad border rounded p-2" data-signature-pad>
                        <canvas class="w-100" width="640" height="180" aria-label="Area tanda tangan Pengawas 1"></canvas>
                    </div>
                    <input type="hidden" name="signature_png">
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-clear-signature>Hapus tanda tangan</button>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary"><i class="fa-solid fa-file-signature me-1"></i>Simpan dan minta pengesahan</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <h2 class="h5 fw-bold mb-3">Berita acara tersimpan</h2>
    @if(auth()->user()->isAdmin())
    <form method="get" action="{{ request()->url() }}" class="card mb-4">
        <div class="card-body">
            <h3 class="h6 fw-bold mb-3">Filter berita acara</h3>
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="filter_room">Ruang ujian</label>
                    <input id="filter_room" name="filter_room" class="form-control" value="{{ $filters['filter_room'] ?? '' }}" maxlength="100" placeholder="Contoh: Ruang 1 (harus persis)">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="date_from">Dari tanggal</label>
                    <input id="date_from" type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="date_to">Sampai tanggal</label>
                    <input id="date_to" type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-md-4 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary flex-grow-1">Filter</button>
                    <button type="submit" formaction="{{ route('admin.exam-records.download-all', $menu) }}" class="btn btn-outline-success flex-grow-1" @disabled($records->total() === 0)>
                        <i class="fa-solid fa-download me-1"></i>Unduh semua
                    </button>
                    <a href="{{ request()->url() }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>
    @endif
    <div class="d-grid gap-3">
        @forelse($records as $record)
        <article class="card">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h3 class="h6 fw-bold mb-1">{{ $record->exam_date->format('d-m-Y') }} · {{ $record->room }}</h3>
                        <div class="small text-secondary">{{ $record->subject ?: '—' }} · {{ substr($record->start_time, 0, 5) }}–{{ substr($record->end_time, 0, 5) }}</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge {{ $record->supervisor2_signed_at ? 'text-bg-success' : 'text-bg-warning' }}">
                            {{ $record->supervisor2_signed_at ? 'Disahkan' : 'Menunggu Pengawas 2' }}
                        </span>
                        @if(auth()->user()->isAdmin())
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editExamRecord{{ $record->id }}">
                            <i class="fa-solid fa-pen me-1"></i>Edit
                        </button>
                        <a href="{{ route('admin.exam-records.print', $record) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-print me-1"></i>Cetak PDF
                        </a>
                        <form method="post" action="{{ route('admin.exam-records.destroy', $record) }}" onsubmit="return confirm('Hapus berita acara ini beserta tanda tangannya?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i>Hapus</button>
                        </form>
                        @endif
                    </div>
                </div>

                @if($record->last_admin_edited_at)
                <div class="alert alert-warning small">
                    Data diperbarui oleh admin{{ $record->lastAdminEditor ? ' '.$record->lastAdminEditor->name : '' }}
                    pada {{ $record->last_admin_edited_at->format('d-m-Y H:i') }}.
                    @if($record->supervisor1_signature_path || $record->supervisor2_signature_path)
                    Tanda tangan yang ditampilkan berasal dari sebelum perubahan ini.
                    @endif
                </div>
                @endif

                <dl class="row mb-3">
                    <dt class="col-sm-4">Mata pelajaran</dt><dd class="col-sm-8">{{ $record->subject ?: '—' }}</dd>
                    <dt class="col-sm-4">Peserta seharusnya</dt><dd class="col-sm-8">{{ $record->expected_participants }}</dd>
                    <dt class="col-sm-4">Hadir / tidak hadir</dt><dd class="col-sm-8">{{ $record->present_count }} / {{ $record->absent_count }}</dd>
                    <dt class="col-sm-4">Nama tidak hadir</dt><dd class="col-sm-8">{{ $record->absent_names ?: '—' }}</dd>
                    <dt class="col-sm-4">Catatan tes</dt><dd class="col-sm-8">{{ $record->test_notes ?: '—' }}</dd>
                    <dt class="col-sm-4">Pengawas 1</dt><dd class="col-sm-8">{{ $record->supervisor1_name }} · NIP {{ $record->supervisor1_nip }}</dd>
                    <dt class="col-sm-4">Pengawas 2</dt><dd class="col-sm-8">{{ $record->supervisor2_name }} · NIP {{ $record->supervisor2_nip }}</dd>
                </dl>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="small fw-semibold mb-1">Tanda tangan Pengawas 1</div>
                        <img src="{{ route('exam-records.signature', [$record, 1]) }}" alt="Tanda tangan {{ $record->supervisor1_name }}" class="border rounded bg-white p-2" style="max-width: 100%; height: 90px">
                    </div>
                    @if($record->supervisor2_signed_at)
                    <div class="col-md-6">
                        <div class="small fw-semibold mb-1">Tanda tangan Pengawas 2</div>
                        <img src="{{ route('exam-records.signature', [$record, 2]) }}" alt="Tanda tangan {{ $record->supervisor2_name }}" class="border rounded bg-white p-2" style="max-width: 100%; height: 90px">
                        <div class="small text-secondary mt-1">Ditandatangani {{ $record->supervisor2_signed_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</div>
                    </div>
                    @endif
                </div>

                @if(!$record->supervisor2_signed_at && auth()->id() === $record->supervisor2_user_id)
                <form method="post" action="{{ route('exam-records.sign', $record) }}" class="border-top pt-3">
                    @csrf
                    <h4 class="h6 fw-bold">Periksa dan sahkan berita acara</h4>
                    <p class="small text-secondary">Dengan menandatangani, Anda mengonfirmasi telah memeriksa isi berita acara ini.</p>
                    <label class="form-label">Tanda tangan digital Pengawas 2</label>
                    <div class="signature-pad border rounded p-2" data-signature-pad>
                        <canvas class="w-100" width="640" height="180" aria-label="Area tanda tangan Pengawas 2"></canvas>
                    </div>
                    <input type="hidden" name="signature_png">
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-clear-signature>Hapus tanda tangan</button>
                    <button class="btn btn-success d-block mt-3"><i class="fa-solid fa-check me-1"></i>Tandatangani dan sahkan</button>
                </form>
                @endif
            </div>
        </article>
        @if(auth()->user()->isAdmin())
        <div class="modal fade exam-record-edit-modal" id="editExamRecord{{ $record->id }}" tabindex="-1" aria-labelledby="editExamRecordLabel{{ $record->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="post" action="{{ route('admin.exam-records.update', $record) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h2 class="h5 modal-title" id="editExamRecordLabel{{ $record->id }}">Edit berita acara</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            @if($record->supervisor1_signature_path || $record->supervisor2_signature_path)
                            <div class="alert alert-warning small">Tanda tangan tidak dihapus. Setelah perubahan, tanda tangan tercatat sebagai tanda tangan sebelum data diedit.</div>
                            @endif
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Kegiatan terkait <span class="text-secondary">(opsional)</span></label>
                                    <select name="agenda_id" class="form-select">
                                        <option value="">Tidak dikaitkan</option>
                                        @foreach($agendas as $agenda)
                                        <option value="{{ $agenda->id }}" @selected($record->agenda_id == $agenda->id)>{{ $agenda->date->format('d/m/Y') }} · {{ $agenda->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Tanggal</label>
                                    <input type="date" name="exam_date" class="form-control" value="{{ $record->exam_date->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Jam mulai</label>
                                    <input type="time" name="start_time" class="form-control" value="{{ substr($record->start_time, 0, 5) }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Jam selesai</label>
                                    <input type="time" name="end_time" class="form-control" value="{{ substr($record->end_time, 0, 5) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Mata Pelajaran</label>
                                    <input name="subject" class="form-control" value="{{ $record->subject }}" maxlength="150" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Ruang</label>
                                    <input name="room" class="form-control" value="{{ $record->room }}" maxlength="100" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jumlah peserta seharusnya</label>
                                    <input type="number" min="0" name="expected_participants" class="form-control" value="{{ $record->expected_participants }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jumlah hadir</label>
                                    <input type="number" min="0" name="present_count" class="form-control" value="{{ $record->present_count }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jumlah tidak hadir</label>
                                    <input type="number" min="0" name="absent_count" class="form-control" value="{{ $record->absent_count }}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Nama tidak hadir</label>
                                    <textarea name="absent_names" class="form-control" rows="2" maxlength="5000">{{ $record->absent_names }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Catatan selama tes</label>
                                    <textarea name="test_notes" class="form-control" rows="3" maxlength="5000">{{ $record->test_notes }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Pengawas 1</label>
                                    <input class="form-control" value="{{ $record->supervisor1_name }} — NIP {{ $record->supervisor1_nip }}" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Pengawas 2</label>
                                    <input class="form-control" value="{{ $record->supervisor2_name }} — NIP {{ $record->supervisor2_nip }}" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
        @empty
        <div class="card"><div class="card-body text-center text-secondary p-4">Belum ada berita acara.</div></div>
        @endforelse
    </div>
    @if($records->hasPages())
    <div class="mt-4">{{ $records->links() }}</div>
    @endif
</div>
<style>
    .exam-record-edit-modal .modal-content {
        max-height: calc(100vh - 2rem);
        max-height: calc(100dvh - 2rem);
    }
    .exam-record-edit-modal .modal-content > form {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
    }
    .exam-record-edit-modal .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .signature-pad { background: #fff; touch-action: none; }
    .signature-pad canvas { display: block; height: 150px; cursor: crosshair; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.exam-record-edit-modal').forEach(function (modal) {
            document.body.appendChild(modal);
        });
        document.querySelectorAll('[data-signature-pad]').forEach(function (pad) {
            const canvas = pad.querySelector('canvas');
            const context = canvas.getContext('2d');
            const form = pad.closest('form');
            const input = form.querySelector('[name="signature_png"]');
            let drawing = false;
            let signed = false;

            context.strokeStyle = '#172554';
            context.lineWidth = 3;
            context.lineCap = 'round';
            context.lineJoin = 'round';

            function point(event) {
                const bounds = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - bounds.left) * canvas.width / bounds.width,
                    y: (event.clientY - bounds.top) * canvas.height / bounds.height
                };
            }

            canvas.addEventListener('pointerdown', function (event) {
                drawing = true;
                signed = true;
                canvas.setPointerCapture(event.pointerId);
                const position = point(event);
                context.beginPath();
                context.moveTo(position.x, position.y);
                context.lineTo(position.x + 0.1, position.y + 0.1);
                context.stroke();
            });
            canvas.addEventListener('pointermove', function (event) {
                if (!drawing) return;
                const position = point(event);
                context.lineTo(position.x, position.y);
                context.stroke();
            });
            canvas.addEventListener('pointerup', function () { drawing = false; });
            canvas.addEventListener('pointercancel', function () { drawing = false; });

            pad.closest('form').querySelector('[data-clear-signature]').addEventListener('click', function () {
                context.clearRect(0, 0, canvas.width, canvas.height);
                input.value = '';
                signed = false;
            });
            form.addEventListener('submit', function (event) {
                if (!signed) {
                    event.preventDefault();
                    alert('Silakan bubuhkan tanda tangan sebelum menyimpan.');
                    return;
                }
                input.value = canvas.toDataURL('image/png');
            });
        });
    });
</script>
@endsection
