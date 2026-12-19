<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_remove_student_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nip' => 'student-admin-1']);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Sinkronisasi Dapodik')
            ->assertSee('Unduh Template Excel')
            ->assertSee('student-sync-loading')
            ->assertSee('Sinkronisasi data siswa sedang berlangsung');
        $this->actingAs($admin)
            ->get(route('admin.students.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($admin)
            ->get(route('admin.students.create'))
            ->assertOk()
            ->assertSee('Nama Ayah')
            ->assertSee('Jarak Rumah ke Sekolah (KM)');

        $template = $this->actingAs($admin)->get(route('admin.students.template'));
        $templatePath = tempnam(sys_get_temp_dir(), 'siswa-template-');
        file_put_contents($templatePath, $template->streamedContent());
        $templateSpreadsheet = IOFactory::load($templatePath);
        try {
            $this->assertSame(
                array_values(Student::dapodikHeaders()),
                $templateSpreadsheet->getActiveSheet()->toArray()[0]
            );
        } finally {
            $templateSpreadsheet->disconnectWorksheets();
            @unlink($templatePath);
        }

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'nama' => 'Siswa Contoh',
                'nipd' => '00017',
                'nisn' => '0012345678',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2008-05-04',
                'nama_ayah' => 'Ayah Contoh',
                'rombel_saat_ini' => 'XI RPL 1',
                'agama' => 'Islam',
            ])
            ->assertRedirect(route('admin.students.index'));

        $student = Student::firstOrFail();
        $this->assertSame('00017', $student->nipd);
        $this->assertSame('0012345678', $student->nisn);
        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertSee('No.', false)
            ->assertSee('>1</td>', false);
        $this->actingAs($admin)
            ->get(route('admin.students.index', ['rombel' => 'XI RPL 1']))
            ->assertOk()
            ->assertSee('Statistik Siswa — XI RPL 1')
            ->assertSee('data-stat="male">1</div>', false)
            ->assertSee('data-stat="female">0</div>', false)
            ->assertSee('Islam: 1');

        $this->actingAs($admin)
            ->from(route('admin.students.create'))
            ->post(route('admin.students.store'), [
                'nama' => 'Siswa Duplikat',
                'nipd' => '00017',
                'nisn' => '0098765432',
            ])
            ->assertSessionHasErrors('nipd');

        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'nama' => 'Siswa Diperbarui',
                'nisn' => '0012345678',
                'nipd' => '00017',
                'rombel_saat_ini' => 'X RPL 1',
            ])
            ->assertRedirect(route('admin.students.index'));

        $this->assertSame('Siswa Diperbarui', $student->fresh()->nama);
        $this->assertSame('X RPL 1', $student->fresh()->rombel_saat_ini);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $student))
            ->assertRedirect();
        $this->assertDatabaseCount('students', 0);
    }

    public function test_only_admin_can_manage_students_and_a_student_needs_a_sync_identifier(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'nip' => 'student-teacher-1']);

        $this->actingAs($teacher)->get(route('admin.students.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.students.template'))->assertForbidden();
        $this->actingAs($teacher)
            ->post(route('admin.students.store'), ['nama' => 'Siswa Tanpa Identitas'])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'nip' => 'student-admin-2']);
        $this->actingAs($admin)
            ->from(route('admin.students.create'))
            ->post(route('admin.students.store'), ['nama' => 'Siswa Tanpa Identitas'])
            ->assertSessionHasErrors('nisn');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_dapodik_sync_updates_by_nisn_and_preserves_fields_not_in_the_uploaded_export(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nip' => 'student-admin-3']);
        $student = Student::create([
            'nama' => 'Nama Lama',
            'nisn' => '0012345678',
            'nipd' => '00017',
            'nama_ayah' => 'Nama Ayah Tersimpan',
            'alamat' => 'Alamat Lama',
        ]);
        $file = $this->dapodikExcel([
            ['Nama', 'NIPD', 'NISN', 'Alamat', 'Tanggal Lahir'],
            ['Nama Baru', '00018', '0012345678', 'Alamat Baru', '2008-05-04'],
        ]);

        try {
            $this->actingAs($admin)
                ->post(route('admin.students.sync'), ['file' => $file])
                ->assertRedirect()
                ->assertSessionHas('success', 'Sinkronisasi selesai: 0 siswa ditambahkan dan 1 siswa diperbarui.');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertDatabaseCount('students', 1);
        $this->assertSame($student->id, Student::firstOrFail()->id);
        $this->assertSame('Nama Baru', $student->fresh()->nama);
        $this->assertSame('00018', $student->fresh()->nipd);
        $this->assertSame('Nama Ayah Tersimpan', $student->fresh()->nama_ayah);
        $this->assertSame('2008-05-04', $student->fresh()->tanggal_lahir);
    }

    public function test_teacher_can_view_and_download_only_students_in_the_selected_class(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'nip' => 'student-teacher-class']);
        Student::create([
            'nama' => '=SUM(1,1)',
            'nipd' => '00031',
            'nisn' => '0000000031',
            'rombel_saat_ini' => 'X RPL 1',
            'tanggal_lahir' => '2008-05-04',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'nik' => '1234567890123456',
            'nomor_rekening_bank' => '0000987654321',
        ]);
        Student::create([
            'nama' => 'Siswa Kelas Lain',
            'nipd' => '00032',
            'nisn' => '0000000032',
            'rombel_saat_ini' => 'X RPL 1',
            'jenis_kelamin' => 'Perempuan',
            'agama' => 'Kristen',
            'nik' => '9876543210987654',
            'nomor_rekening_bank' => '0000123456789',
        ]);
        Student::create([
            'nama' => 'Siswa Kelas Berbeda',
            'nipd' => '00033',
            'nisn' => '0000000033',
            'rombel_saat_ini' => 'X RPL 2',
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.students.index'))
            ->assertOk()
            ->assertSee('X RPL 1')
            ->assertSee('X RPL 2')
            ->assertDontSee('=SUM(1,1)');

        $classUrl = route('guru.students.index', ['rombel' => 'X RPL 1']);
        $this->actingAs($teacher)
            ->get($classUrl)
            ->assertOk()
            ->assertSee(route('guru.students.index'), false)
            ->assertSee('>1</td>', false)
            ->assertSee('>2</td>', false)
            ->assertSee('04 Mei 2008')
            ->assertSee('data-stat="male">1</div>', false)
            ->assertSee('data-stat="female">1</div>', false)
            ->assertSee('Islam: 1')
            ->assertSee('Kristen: 1')
            ->assertSee('=SUM(1,1)')
            ->assertDontSee('Siswa Kelas Berbeda')
            ->assertSee(route('guru.students.download'), false)
            ->assertSee('student-data-agreement');

        $this->actingAs($teacher)
            ->get(route('guru.students.index', ['rombel' => '*']))
            ->assertOk()
            ->assertSee('Siswa Semua Rombel')
            ->assertSee('data-stat="total">3</div>', false)
            ->assertSee('data-stat="male">2</div>', false)
            ->assertSee('data-stat="female">1</div>', false)
            ->assertSee('Siswa Kelas Berbeda');

        $this->actingAs($teacher)->get(route('admin.students.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.students.create'))->assertForbidden();

        $this->actingAs($teacher)
            ->from($classUrl)
            ->get(route('guru.students.download', ['rombel' => 'X RPL 1']))
            ->assertSessionHasErrors('agreement');

        $download = $this->actingAs($teacher)
            ->get(route('guru.students.download', ['rombel' => 'X RPL 1', 'agreement' => '1']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $downloadPath = tempnam(sys_get_temp_dir(), 'siswa-kelas-');
        file_put_contents($downloadPath, $download->streamedContent());
        $spreadsheet = IOFactory::load($downloadPath);
        try {
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            $headers = ['No', ...array_values(Student::dapodikHeaders())];
            $fields = array_keys(Student::dapodikHeaders());

            $this->assertSame($headers, $rows[0]);
            $this->assertCount(3, $rows);
            $this->assertSame(1, $sheet->getCell('A2')->getValue());
            $this->assertSame(2, $sheet->getCell('A3')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A2')->getDataType());
            $this->assertSame('=SUM(1,1)', $rows[1][1]);
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
            $this->assertSame('1234567890123456', $rows[1][array_search('nik', $fields, true) + 1]);
            $this->assertSame('0000987654321', $rows[1][array_search('nomor_rekening_bank', $fields, true) + 1]);
            $this->assertSame('2008-05-04', $rows[1][array_search('tanggal_lahir', $fields, true) + 1]);
        } finally {
            $spreadsheet->disconnectWorksheets();
            @unlink($downloadPath);
        }

        $allDownload = $this->actingAs($teacher)
            ->get(route('guru.students.download', ['rombel' => '*', 'agreement' => '1']))
            ->assertOk();
        $allDownloadPath = tempnam(sys_get_temp_dir(), 'siswa-semua-');
        file_put_contents($allDownloadPath, $allDownload->streamedContent());
        $allSpreadsheet = IOFactory::load($allDownloadPath);
        try {
            $this->assertCount(4, $allSpreadsheet->getActiveSheet()->toArray());
        } finally {
            $allSpreadsheet->disconnectWorksheets();
            @unlink($allDownloadPath);
        }

        $this->actingAs($teacher)
            ->from($classUrl)
            ->get(route('guru.students.download', ['rombel' => 'Kelas Tidak Ada', 'agreement' => '1']))
            ->assertSessionHasErrors('rombel');
    }

    private function dapodikExcel(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'dapodik-');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            'ekspor-dapodik.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
