<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { color: #111; font: 14px DejaVu Sans, sans-serif; margin: 28px; }
        .letterhead { display: block; margin: 0 auto 20px; max-width: 100%; width: 100%; }
        h1 { font-size: 16px; margin: 2px; text-align: center; }
        .subtitle { margin: 0 0 28px; text-align: center; }
        table { border-collapse: collapse; margin: 18px 0; width: 100%; }
        th, td { padding: 9px; text-align: left; vertical-align: top; }
        th { width: 34%; }
        .details td { border-bottom: 1px solid #555; }
        .signatures { margin-top: 40px; }
        .signatures td { text-align: center; width: 50%; }
        .signature { height: 85px; margin: 10px auto; max-width: 100%; }
        .notice { border: 1px solid #9a6700; background: #fff8c5; padding: 10px; }
    </style>
</head>
<body>
    <img class="letterhead" src="{{ $letterheadDataUri }}" alt="Kop surat SMK Negeri 4 Kendal">
    <h1>{{ strtoupper($menu->title) }}</h1>
    <h1>TAHUN {{ $record->exam_date->format('Y') }}</h1><br>

    @if($record->last_admin_edited_at)
    <p class="notice">
        Data diperbarui oleh admin{{ $record->lastAdminEditor ? ' '.$record->lastAdminEditor->name : '' }}
        pada {{ $record->last_admin_edited_at->format('d-m-Y H:i') }}.
        @if($record->supervisor1_signature_path || $record->supervisor2_signature_path)
        Tanda tangan yang ditampilkan berasal dari sebelum perubahan ini.
        @endif
    </p>
    @endif
    <p>Pada hari ini {{ $record->exam_date->locale('id')->translatedFormat('l') }}
       tanggal {{ $record->exam_date->format('d') }}
       bulan {{ $record->exam_date->locale('id')->translatedFormat('F') }}
       tahun {{ $record->exam_date->format('Y') }}, di SMK Negeri 4 Kendal telah diselenggarakan Ujian,
       dari pukul {{ substr($record->start_time, 0, 5) }} sampai dengan pukul {{ substr($record->end_time, 0, 5) }}.</p>
    <table class="details">
        <tbody>
            <tr><th>Mata Pelajaran</th><td>: {{ $record->subject ?: '—' }}</td></tr>
            <tr><th>Ruang</th><td>: {{ $record->room }}</td></tr>
            <tr><th>Jumlah peserta seharusnya</th><td>: {{ $record->expected_participants }}</td></tr>
            <tr><th>Jumlah hadir</th><td>: {{ $record->present_count }}</td></tr>
            <tr><th>Jumlah tidak hadir</th><td>: {{ $record->absent_count }}</td></tr>
            <tr><th>Nama tidak hadir</th><td>: {{ $record->absent_names ?: '—' }}</td></tr>
            <tr><th>Catatan selama tes</th><td>: {{ $record->test_notes ?: '—' }}</td></tr>
            <tr><th>Status</th><td>: {{ $record->supervisor2_signed_at ? 'Disahkan' : 'Menunggu Pengawas 2' }}</td></tr>
        </tbody>
    </table>
    <p>Yang membuat berita acara:</p>

    <table class="signatures">
        <tbody>
            <tr>
                <td>
                    <strong>Pengawas 1</strong>
                    @if($supervisor1SignatureDataUri)
                    <img class="signature" src="{{ $supervisor1SignatureDataUri }}" alt="Tanda tangan Pengawas 1">
                    @else
                    <div class="signature"></div>
                    @endif
                    <div>{{ $record->supervisor1_name }}</div>
                    <div>NIP {{ $record->supervisor1_nip }}</div>
                </td>
                <td>
                    <strong>Pengawas 2</strong>
                    @if($supervisor2SignatureDataUri)
                    <img class="signature" src="{{ $supervisor2SignatureDataUri }}" alt="Tanda tangan Pengawas 2">
                    @else
                    <div class="signature">{{ $record->supervisor2_signed_at ? '' : 'Belum ditandatangani' }}</div>
                    @endif
                    <div>{{ $record->supervisor2_name }}</div>
                    <div>NIP {{ $record->supervisor2_nip }}</div>
                    @if($record->supervisor2_signed_at)
                    <small>Ditandatangani {{ $record->supervisor2_signed_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</small>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
