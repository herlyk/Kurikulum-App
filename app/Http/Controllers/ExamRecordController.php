<?php

namespace App\Http\Controllers;

use App\Models\ExamRecord;
use App\Models\Agenda;
use App\Models\Menu;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipStream\ZipStream;

class ExamRecordController extends Controller
{
    public function store(Request $request, Menu $menu)
    {
        abort_unless($menu->is_active && $menu->content_type === 'exam_minutes', 404);
        abort_unless($request->user()->role === 'guru', 403);

        $data = $request->validate([
            'agenda_id' => ['nullable', 'integer', 'exists:agenda,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'subject' => ['required', 'string', 'max:150'],
            'room' => ['required', 'string', 'max:100'],
            'expected_participants' => ['required', 'integer', 'min:0'],
            'present_count' => ['required', 'integer', 'min:0'],
            'absent_count' => ['required', 'integer', 'min:0'],
            'absent_names' => ['nullable', 'string', 'max:5000'],
            'test_notes' => ['nullable', 'string', 'max:5000'],
            'supervisor2_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'guru')),
            ],
            'signature_png' => ['required', 'string', 'max:200000'],
        ]);

        $user = $request->user();
        if ((int) $data['supervisor2_user_id'] === $user->id) {
            throw ValidationException::withMessages([
                'supervisor2_user_id' => 'Pengawas kedua harus berbeda dari pengawas yang sedang login.',
            ]);
        }

        $signature = $this->decodeSignature($data['signature_png']);
        $supervisor2 = User::where('role', 'guru')->findOrFail($data['supervisor2_user_id']);

        $record = DB::transaction(function () use ($data, $menu, $user, $supervisor2, $signature) {
            $record = ExamRecord::create([
                'menu_id' => $menu->id,
                'agenda_id' => $data['agenda_id'] ?? null,
                'exam_date' => $data['exam_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'subject' => $data['subject'],
                'room' => $data['room'],
                'expected_participants' => $data['expected_participants'],
                'present_count' => $data['present_count'],
                'absent_count' => $data['absent_count'],
                'absent_names' => $data['absent_names'] ?? null,
                'test_notes' => $data['test_notes'] ?? null,
                'supervisor1_user_id' => $user->id,
                'supervisor1_name' => $user->name,
                'supervisor1_nip' => $user->nip,
                'supervisor2_user_id' => $supervisor2->id,
                'supervisor2_name' => $supervisor2->name,
                'supervisor2_nip' => $supervisor2->nip,
            ]);

            $path = 'exam-records/'.$record->id.'/supervisor-1.png';
            if (! Storage::disk('local')->put($path, $signature)) {
                throw new RuntimeException('Tanda tangan Pengawas 1 gagal disimpan.');
            }

            $record->update(['supervisor1_signature_path' => $path]);

            return $record;
        });

        return back()->with('success', 'Berita acara berhasil disimpan dan menunggu tanda tangan Pengawas 2.');
    }

    public function sign(Request $request, ExamRecord $examRecord)
    {
        abort_unless(
            $request->user()->role === 'guru'
            && $examRecord->supervisor2_user_id === $request->user()->id,
            403
        );

        $data = $request->validate([
            'signature_png' => ['required', 'string', 'max:200000'],
        ]);
        $signature = $this->decodeSignature($data['signature_png']);

        DB::transaction(function () use ($examRecord, $signature) {
            $record = ExamRecord::whereKey($examRecord->id)->lockForUpdate()->firstOrFail();
            abort_if($record->supervisor2_signed_at, 409, 'Berita acara ini sudah ditandatangani.');

            $path = 'exam-records/'.$record->id.'/supervisor-2.png';
            if (! Storage::disk('local')->put($path, $signature)) {
                throw new RuntimeException('Tanda tangan Pengawas 2 gagal disimpan.');
            }

            $record->update([
                'supervisor2_signature_path' => $path,
                'supervisor2_signed_at' => now(),
            ]);
        });

        return back()->with('success', 'Berita acara berhasil ditandatangani dan disahkan.');
    }

    public function signature(Request $request, ExamRecord $examRecord, string $slot)
    {
        abort_unless(
            $request->user()->isAdmin()
            || in_array($request->user()->id, [
                $examRecord->supervisor1_user_id,
                $examRecord->supervisor2_user_id,
            ], true),
            403
        );

        $path = match ($slot) {
            '1' => $examRecord->supervisor1_signature_path,
            '2' => $examRecord->supervisor2_signature_path,
            default => null,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    public function update(Request $request, ExamRecord $examRecord)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'agenda_id' => ['nullable', 'integer', 'exists:agenda,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'subject' => ['required', 'string', 'max:150'],
            'room' => ['required', 'string', 'max:100'],
            'expected_participants' => ['required', 'integer', 'min:0'],
            'present_count' => ['required', 'integer', 'min:0'],
            'absent_count' => ['required', 'integer', 'min:0'],
            'absent_names' => ['nullable', 'string', 'max:5000'],
            'test_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $examRecord->update([
            ...$data,
            'last_admin_edited_by_user_id' => $request->user()->id,
            'last_admin_edited_at' => now(),
        ]);

        return back()->with('success', 'Berita acara diperbarui. Tanda tangan lama tetap tersimpan dan ditandai sebagai sebelum perubahan.');
    }

    public function destroy(Request $request, ExamRecord $examRecord)
    {
        abort_unless($request->user()->isAdmin(), 403);

        foreach ([$examRecord->supervisor1_signature_path, $examRecord->supervisor2_signature_path] as $path) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
        }

        $examRecord->delete();

        return back()->with('success', 'Berita acara berhasil dihapus.');
    }

    public function print(Request $request, ExamRecord $examRecord)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $examRecord->load(['menu', 'lastAdminEditor']);

        return view('menu.exam-minutes-print', [
            'record' => $examRecord,
            'menu' => $examRecord->menu,
        ]);
    }

    public function downloadAll(Request $request, Menu $menu)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($menu->content_type === 'exam_minutes', 404);

        $filters = $request->validate([
            'filter_room' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $records = ExamRecord::with('lastAdminEditor')
            ->where('menu_id', $menu->id)
            ->when(filled($filters['filter_room'] ?? null), fn ($query) => $query->where(
                'room',
                $filters['filter_room']
            ))
            ->when(filled($filters['date_from'] ?? null), fn ($query) => $query->whereDate(
                'exam_date',
                '>=',
                $filters['date_from']
            ))
            ->when(filled($filters['date_to'] ?? null), fn ($query) => $query->whereDate(
                'exam_date',
                '<=',
                $filters['date_to']
            ))
            ->latest()
            ->get();

        abort_if($records->isEmpty(), 404, 'Tidak ada berita acara yang cocok untuk diunduh.');

        $letterheadPath = public_path('kop.png');
        if (! is_file($letterheadPath)) {
            throw new RuntimeException('Kop surat tidak ditemukan.');
        }
        $letterhead = file_get_contents($letterheadPath);
        if ($letterhead === false) {
            throw new RuntimeException('Kop surat gagal dibaca.');
        }
        $letterheadDataUri = 'data:image/png;base64,'.base64_encode($letterhead);
	
	$firstRecord = $records->first();
        $dateSuffix = $firstRecord?->exam_date 
            ? '-' . $firstRecord->exam_date->format('Y-m-d') 
            : '';

        return response()->streamDownload(function () use ($records, $menu, $letterheadDataUri) {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('Aliran unduhan ZIP gagal dibuka.');
            }
            $zip = new ZipStream(outputStream: $output, sendHttpHeaders: false);

            foreach ($records as $record) {
                $pdf = Pdf::loadView('menu.exam-minutes-pdf', [
                    'record' => $record,
                    'menu' => $menu,
                    'letterheadDataUri' => $letterheadDataUri,
                    'supervisor1SignatureDataUri' => $this->signatureDataUri($record->supervisor1_signature_path),
                    'supervisor2SignatureDataUri' => $this->signatureDataUri($record->supervisor2_signature_path),
                ])->setPaper('a4');

                $filename = sprintf(
                    'berita-acara-%s-%s-%s.pdf',
                    $record->id,
                    $record->exam_date->format('Y-m-d'),
                    Str::slug($record->room) ?: 'ruang'
                );
                $zip->addFile(fileName: $filename, data: $pdf->output());
            }

            $zip->finish();
        }, Str::slug($menu->title).$dateSuffix.'.zip', [
            'Content-Type' => 'application/zip',
        ]);
    }

    private function signatureDataUri(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            throw new RuntimeException('Berkas tanda tangan berita acara tidak ditemukan.');
        }

        return 'data:image/png;base64,'.base64_encode($disk->get($path));
    }

    private function decodeSignature(string $data): string
    {
        if (! preg_match('/\Adata:image\/png;base64,([A-Za-z0-9+\/]+={0,2})\z/', $data, $matches)) {
            throw ValidationException::withMessages([
                'signature_png' => 'Tanda tangan wajib berupa gambar PNG yang valid.',
            ]);
        }

        $signature = base64_decode($matches[1], true);
        if ($signature === false || ! str_starts_with($signature, "\x89PNG\r\n\x1a\n")) {
            throw ValidationException::withMessages([
                'signature_png' => 'Tanda tangan wajib berupa gambar PNG yang valid.',
            ]);
        }

        return $signature;
    }
}
