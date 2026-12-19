<?php
namespace App\Http\Controllers;
use App\Models\{ActivityLog, Agenda, ExamRecord, MenuDocument, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;

class AdminController extends Controller {
    public function teachers(Request $r)
    {
        $search = trim((string) $r->query('q', ''));
        $teachers = User::where('role', 'guru')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.teachers', compact('teachers', 'search'));
    }
    public function storeTeacher(Request $r) { User::create($this->teacherData($r)); return back()->with('success','Akun guru berhasil ditambahkan.'); }
    public function importTeachers(Request $r)
    {
        $r->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']]);
        $rows = IOFactory::load($r->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, true);
        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), array_shift($rows) ?: []);
        $required = ['name', 'nip', 'email', 'password'];
        if (array_diff($required, $headers)) {
            return back()->withErrors(['file' => 'Header Excel wajib: name, nip, email, password.']);
        }

        $column = array_flip($headers);
        $nipSeen = [];
        $emailSeen = [];
        $teachers = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $values = array_map(fn ($key) => trim((string) ($row[$key] ?? '')), $column);
            if (count(array_filter($values, fn ($value) => $value !== '')) === 0) continue;
            $validator = Validator::make($values, [
                'name' => ['required', 'string', 'max:100'],
                'nip' => ['required', 'string', 'max:20', 'unique:users,nip'],
                'email' => ['required', 'email', 'max:100', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ]);
            if ($validator->fails()) {
                $errors[] = 'Baris '.$rowNumber.': '.implode(' ', $validator->errors()->all());
                continue;
            }
            if (isset($nipSeen[$values['nip']])) $errors[] = 'Baris '.$rowNumber.': NIP duplikat di file.';
            if (isset($emailSeen[$values['email']])) $errors[] = 'Baris '.$rowNumber.': email duplikat di file.';
            $nipSeen[$values['nip']] = true;
            $emailSeen[$values['email']] = true;
            $teachers[] = $values;
        }
        if ($errors) return back()->withErrors(['file' => $errors]);

        DB::transaction(function () use ($teachers) {
            foreach ($teachers as $teacher) {
                User::create([
                    'name' => $teacher['name'],
                    'nip' => $teacher['nip'],
                    'email' => $teacher['email'],
                    'password' => Hash::make($teacher['password']),
                    'role' => 'guru',
                ]);
            }
        });
        return back()->with('success', count($teachers).' akun guru berhasil diimport.');
    }
    public function updateTeacher(Request $r, User $teacher) { abort_unless($teacher->role === 'guru',404); $teacher->update($this->teacherData($r, false)); return back()->with('success','Data guru diperbarui.'); }
    public function destroyTeacher(User $teacher) { abort_unless($teacher->role === 'guru',404); $teacher->delete(); return back()->with('success','Akun guru dihapus.'); }
    public function resetPassword(Request $r, User $teacher) { $r->validate(['password'=>'required|string|min:8|confirmed']); $teacher->update(['password'=>Hash::make($r->password)]); return back()->with('success','Password guru berhasil direset.'); }
    private function teacherData(Request $r, bool $new = true): array { $rules=['name'=>'required|string|max:100','nip'=>'required|string|max:20|unique:users,nip'.($new?'':','.$r->route('teacher')->id),'email'=>'required|email|max:100|unique:users,email'.($new?'':','.$r->route('teacher')->id)]; if($new)$rules['password']='required|string|min:8|confirmed'; $data=$r->validate($rules); $data['role']='guru'; if(isset($data['password']))$data['password']=Hash::make($data['password']); return $data; }
    public function reports(Request $request)
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'agenda_id' => ['nullable', 'integer', 'exists:agenda,id'],
        ]);

        $today = now();
        $semesterStart = $today->month <= 6
            ? $today->copy()->startOfYear()
            : $today->copy()->month(7)->startOfMonth();
        $semesterEnd = $semesterStart->month === 1
            ? $semesterStart->copy()->endOfJune()
            : $semesterStart->copy()->endOfYear();

        if (filled($filters['agenda_id'] ?? null)) {
            $filters['date_from'] = null;
            $filters['date_to'] = null;
        } elseif (!$request->hasAny(['date_from', 'date_to'])) {
            $filters['date_from'] = $semesterStart->toDateString();
            $filters['date_to'] = $semesterEnd->toDateString();
        }

        Agenda::query()->each(function (Agenda $agenda) {
            $oldStatus = $agenda->status;
            $agenda->refreshStatus();
            if ($oldStatus !== $agenda->status) {
                $agenda->save();
            }
        });

        $agendas = Agenda::with([
            'creator',
            'documents' => fn ($query) => $query
                ->whereHas('uploader', fn ($uploader) => $uploader->where('role', 'guru'))
                ->with(['uploader', 'menu']),
            'examRecords.menu',
        ])
            ->when(
                filled($filters['agenda_id'] ?? null),
                fn ($query) => $query->whereKey($filters['agenda_id'])
            )
            ->when(
                blank($filters['agenda_id'] ?? null) && filled($filters['date_from'] ?? null),
                fn ($query) => $query->whereDate('date', '>=', $filters['date_from'])
            )
            ->when(
                blank($filters['agenda_id'] ?? null) && filled($filters['date_to'] ?? null),
                fn ($query) => $query->whereDate('date', '<=', $filters['date_to'])
            )
            ->orderBy('date')
            ->orderBy('time_start')
            ->get();

        $completedAgendas = $agendas->where('status', 'selesai')->values();
        $unlinkedDocuments = collect();
        $unlinkedExamRecords = collect();

        if (blank($filters['agenda_id'] ?? null)) {
            $unlinkedDocuments = MenuDocument::with(['uploader', 'menu'])
                ->whereNull('agenda_id')
                ->whereHas('uploader', fn ($query) => $query->where('role', 'guru'))
                ->when(
                    filled($filters['date_from'] ?? null),
                    fn ($query) => $query->whereDate('created_at', '>=', $filters['date_from'])
                )
                ->when(
                    filled($filters['date_to'] ?? null),
                    fn ($query) => $query->whereDate('created_at', '<=', $filters['date_to'])
                )
                ->latest()
                ->get();

            $unlinkedExamRecords = ExamRecord::with('menu')
                ->whereNull('agenda_id')
                ->when(
                    filled($filters['date_from'] ?? null),
                    fn ($query) => $query->whereDate('exam_date', '>=', $filters['date_from'])
                )
                ->when(
                    filled($filters['date_to'] ?? null),
                    fn ($query) => $query->whereDate('exam_date', '<=', $filters['date_to'])
                )
                ->orderBy('exam_date')
                ->get();
        }

        return view('admin.reports', [
            'agendas' => $agendas,
            'completedAgendas' => $completedAgendas,
            'unlinkedDocuments' => $unlinkedDocuments,
            'unlinkedExamRecords' => $unlinkedExamRecords,
            'agendaOptions' => Agenda::orderByDesc('date')->get(['id', 'title', 'date']),
            'filters' => $filters,
            'semesterStart' => $semesterStart,
            'semesterEnd' => $semesterEnd,
            'completionRate' => $agendas->isEmpty()
                ? 0
                : (int) round($completedAgendas->count() / $agendas->count() * 100),
        ]);
    }
    public function logs() { return view('admin.logs',['logs'=>ActivityLog::with(['user','agenda'])->latest('created_at')->paginate(20)]); }
    public function export(string $type) { abort_unless(in_array($type,['excel','pdf']),404); $agendas=Agenda::with('creator')->orderBy('date')->get(); if($type==='excel') return response()->view('exports.excel',compact('agendas'),200,['Content-Type'=>'application/vnd.ms-excel','Content-Disposition'=>'attachment; filename="agenda-kurikulum.xls"']); return response()->view('exports.pdf',compact('agendas'),200,['Content-Type'=>'text/html']); }
}
