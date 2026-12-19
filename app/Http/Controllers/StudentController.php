<?php

namespace App\Http\Controllers;

use App\Models\Student;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentController extends Controller
{
    private const FIELD_LENGTH_LIMITS = [
        'nama' => 191,
        'nipd' => 32,
        'nisn' => 32,
    ];

    public function index(Request $request)
    {
        $classes = $this->availableClasses();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'rombel' => ['nullable', 'string', 'max:255', Rule::in(array_merge(['*'], $classes))],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $selectedClass = $filters['rombel'] ?? '*';
        $students = Student::query()
            ->when($selectedClass !== '*', fn ($query) => $query->where('rombel_saat_ini', $selectedClass))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nama', 'like', '%'.$search.'%')
                    ->orWhere('nipd', 'like', '%'.$search.'%')
                    ->orWhere('nisn', 'like', '%'.$search.'%');
            }))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();
        $statistics = $this->studentStatistics($selectedClass === '*' ? null : $selectedClass);

        return view('admin.students.index', [
            'students' => $students,
            'search' => $search,
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'statistics' => $statistics,
            'statisticsScope' => $selectedClass === '*' ? 'Semua Rombel' : $selectedClass,
        ]);
    }

    public function teacherIndex(Request $request)
    {
        $classes = $this->availableClasses();
        $filters = $request->validate([
            'rombel' => ['nullable', 'string', 'max:255', Rule::in(array_merge(['*'], $classes))],
        ]);
        $selectedClass = $filters['rombel'] ?? null;
        $students = $selectedClass !== null
            ? Student::query()
                ->when($selectedClass !== '*', fn ($query) => $query->where('rombel_saat_ini', $selectedClass))
                ->orderBy('nama')
                ->paginate(25)
                ->withQueryString()
            : null;
        $statistics = $selectedClass !== null
            ? $this->studentStatistics($selectedClass === '*' ? null : $selectedClass)
            : null;

        return view('students.teacher-index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'selectedClassLabel' => $selectedClass === '*'
                ? 'Semua Rombel'
                : $selectedClass,
            'statistics' => $statistics,
            'students' => $students,
        ]);
    }

    public function downloadClass(Request $request)
    {
        $filters = $request->validate([
            'rombel' => ['required', 'string', 'max:255', Rule::in(array_merge(['*'], $this->availableClasses()))],
            'agreement' => ['accepted'],
        ]);
        $class = $filters['rombel'];
        $headers = Student::dapodikHeaders();
        $fields = array_keys($headers);
        $students = Student::query()
            ->when($class !== '*', fn ($query) => $query->where('rombel_saat_ini', $class))
            ->orderBy('nama')
            ->get($fields);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');
        $sheet->fromArray([['No', ...array_values($headers)]], null, 'A1');
        $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex(count($headers) + 1).'1')->getFont()->setBold(true);

        foreach ($students as $rowIndex => $student) {
            $sheet->setCellValueExplicit('A'.($rowIndex + 2), $rowIndex + 1, DataType::TYPE_NUMERIC);
            foreach ($fields as $columnIndex => $field) {
                $value = $student->getAttribute($field);
                $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 2).($rowIndex + 2);
                $sheet->setCellValueExplicit($coordinate, $value === null ? '' : (string) $value, DataType::TYPE_STRING);
            }
        }

        $filename = 'data-siswa-'.(Str::slug($class === '*' ? 'semua-rombel' : $class) ?: 'kelas').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet) {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadTemplate()
    {
        $headers = Student::dapodikHeaders();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');
        $sheet->fromArray([array_values($headers)], null, 'A1');

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastColumn}1")->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(36);
        $sheet->freezePane('A2');

        $dataRange = "A2:{$lastColumn}200";
        $sheet->getStyle($dataRange)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $dateColumn = Coordinate::stringFromColumnIndex(array_search('tanggal_lahir', array_keys($headers), true) + 1);
        $sheet->getStyle("{$dateColumn}2:{$dateColumn}200")->getNumberFormat()->setFormatCode('dd/mm/yyyy');

        foreach (range(1, count($headers)) as $columnIndex) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet) {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-sinkron-siswa-dapodik.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function create()
    {
        return view('admin.students.form', [
            'student' => new Student,
            'groups' => Student::FIELD_GROUPS,
        ]);
    }

    public function store(Request $request)
    {
        Student::create($this->validatedStudent($request));

        return redirect()->route('admin.students.index')->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(Student $student)
    {
        return view('admin.students.form', [
            'student' => $student,
            'groups' => Student::FIELD_GROUPS,
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validatedStudent($request));

        return redirect()->route('admin.students.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return back()->with('success', 'Data siswa berhasil dihapus.');
    }

    public function sync(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ]);

        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, true, true);
        } catch (Exception $exception) {
            return back()->withErrors(['file' => 'Berkas Excel tidak dapat dibaca. Pastikan berkas berasal dari ekspor Dapodik.']);
        }
        $headers = array_shift($rows) ?: [];
        $columns = [];

        foreach ($headers as $column => $header) {
            $normalized = $this->normalizeHeader((string) $header);
            if ($normalized === '') {
                continue;
            }

            foreach (Student::dapodikHeaders() as $field => $label) {
                if ($normalized === $this->normalizeHeader($label)) {
                    $columns[$field] = $column;
                    break;
                }
            }
        }

        if (! isset($columns['nama']) || (! isset($columns['nisn']) && ! isset($columns['nipd']))) {
            return back()->withErrors([
                'file' => 'Format berkas tidak dikenali. Pastikan ekspor Dapodik memiliki kolom Nama dan NISN atau NIPD.',
            ]);
        }

        $students = [];
        $seenIdentifiers = ['nisn' => [], 'nipd' => []];
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $data = [];

            foreach ($columns as $field => $column) {
                $value = trim((string) ($row[$column] ?? ''));
                $data[$field] = $value === '' ? null : $value;
            }

            if (count(array_filter($data, fn ($value) => $value !== null)) === 0) {
                continue;
            }

            if (blank($data['nama'] ?? null) || (blank($data['nisn'] ?? null) && blank($data['nipd'] ?? null))) {
                $errors[] = 'Baris '.$rowNumber.': Nama dan salah satu dari NISN/NIPD wajib diisi.';

                continue;
            }

            foreach (['nisn', 'nipd'] as $identifier) {
                if (filled($data[$identifier] ?? null) && isset($seenIdentifiers[$identifier][$data[$identifier]])) {
                    $errors[] = 'Baris '.$rowNumber.': '.$identifier.' duplikat di dalam berkas.';

                    continue 2;
                }
                if (filled($data[$identifier] ?? null)) {
                    $seenIdentifiers[$identifier][$data[$identifier]] = true;
                }
            }

            foreach ($data as $field => $value) {
                $limit = self::FIELD_LENGTH_LIMITS[$field] ?? 255;
                if ($value !== null && mb_strlen($value) > $limit) {
                    $errors[] = 'Baris '.$rowNumber.': nilai kolom '.$field.' melebihi '.$limit.' karakter.';

                    continue 2;
                }
            }

            if (filled($data['tanggal_lahir'])) {
                try {
                    $data['tanggal_lahir'] = $this->normalizeDate($data['tanggal_lahir']);
                } catch (\InvalidArgumentException $exception) {
                    $errors[] = 'Baris '.$rowNumber.': format Tanggal Lahir tidak valid.';

                    continue;
                }
            }

            $students[] = $data;
        }

        if ($errors) {
            return back()->withErrors(['file' => $errors]);
        }

        if ($students === []) {
            return back()->withErrors(['file' => 'Berkas tidak berisi data siswa untuk disinkronkan.']);
        }

        $counts = ['created' => 0, 'updated' => 0];

        DB::transaction(function () use ($students, &$counts) {
            foreach ($students as $data) {
                $byNisn = filled($data['nisn'] ?? null)
                    ? Student::where('nisn', $data['nisn'])->first()
                    : null;
                $byNipd = filled($data['nipd'] ?? null)
                    ? Student::where('nipd', $data['nipd'])->first()
                    : null;

                if ($byNisn && $byNipd && $byNisn->isNot($byNipd)) {
                    throw ValidationException::withMessages([
                        'file' => 'NISN dan NIPD pada berkas menunjuk ke data siswa yang berbeda.',
                    ]);
                }

                $student = $byNisn ?: $byNipd;
                $isNew = ! $student;
                $student ??= new Student;

                foreach (['nisn', 'nipd'] as $identifier) {
                    if (filled($data[$identifier] ?? null) && Student::where($identifier, $data[$identifier])
                        ->when($student->exists, fn ($query) => $query->whereKeyNot($student->id))
                        ->exists()) {
                        throw ValidationException::withMessages([
                            'file' => 'NISN atau NIPD pada berkas sudah digunakan oleh data siswa lain.',
                        ]);
                    }
                }

                $student->fill($data)->save();
                $counts[$isNew ? 'created' : 'updated']++;
            }
        });

        return back()->with(
            'success',
            'Sinkronisasi selesai: '.$counts['created'].' siswa ditambahkan dan '.$counts['updated'].' siswa diperbarui.'
        );
    }

    private function validatedStudent(Request $request): array
    {
        $rules = array_fill_keys(Student::fieldKeys(), ['nullable', 'string', 'max:255']);
        $rules['nama'] = ['required', 'string', 'max:191'];
        $rules['tanggal_lahir'] = ['nullable', 'date'];
        $rules['email'] = ['nullable', 'email', 'max:255'];
        $student = $request->route('student');
        foreach (['nipd', 'nisn'] as $identifier) {
            $rules[$identifier] = [
                'nullable',
                'string',
                'max:32',
                Rule::unique('students', $identifier)->ignore($student?->id),
            ];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request) {
            if (blank($request->input('nisn')) && blank($request->input('nipd'))) {
                $validator->errors()->add('nisn', 'NISN atau NIPD wajib diisi.');
            }
        });

        return $validator->validate();
    }

    private function normalizeHeader(string $header): string
    {
        return mb_strtolower(preg_replace('/[^a-z0-9]/i', '', trim($header)));
    }

    private function normalizeDate(string $value): string
    {
        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!m/d/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->format('Y-m-d');
            }
        }

        throw new \InvalidArgumentException('Tanggal tidak valid.');
    }

    private function availableClasses(): array
    {
        return Student::query()
            ->whereNotNull('rombel_saat_ini')
            ->where('rombel_saat_ini', '<>', '')
            ->distinct()
            ->orderBy('rombel_saat_ini')
            ->pluck('rombel_saat_ini')
            ->all();
    }

    private function studentStatistics(?string $class): array
    {
        $students = Student::query()
            ->when($class !== null, fn ($query) => $query->where('rombel_saat_ini', $class))
            ->get(['jenis_kelamin', 'agama']);
        $genderCounts = [
            'Laki-laki' => 0,
            'Perempuan' => 0,
            'Lainnya/Belum diisi' => 0,
        ];
        $religionCounts = [];

        foreach ($students as $student) {
            $gender = mb_strtolower(trim((string) $student->jenis_kelamin));
            $gender = preg_replace('/[\s_-]+/u', '', $gender);
            $genderKey = match ($gender) {
                'l', 'laki', 'lakilaki', 'male', 'm' => 'Laki-laki',
                'p', 'perempuan', 'female', 'f' => 'Perempuan',
                default => 'Lainnya/Belum diisi',
            };
            $genderCounts[$genderKey]++;

            $religion = trim((string) $student->agama);
            $religion = $religion === '' ? 'Belum diisi' : $religion;
            $religionCounts[$religion] = ($religionCounts[$religion] ?? 0) + 1;
        }

        uksort($religionCounts, fn ($left, $right) => strnatcasecmp($left, $right));

        return [
            'total' => $students->count(),
            'genders' => $genderCounts,
            'religions' => $religionCounts,
        ];
    }
}
