<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\ExamRecord;
use App\Models\Menu;
use App\Models\MenuDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_associate_a_document_upload_with_an_agenda(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['nip' => 'report-teacher-1', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Dokumen Kegiatan',
            'url' => '/dokumen-kegiatan',
            'content_type' => 'upload',
            'is_active' => true,
        ]);
        $agenda = $this->createAgenda($teacher, 'Lokakarya Kurikulum', '2026-12-01');

        $this->actingAs($teacher)
            ->post(route('menu-documents.store', $menu), [
                'agenda_id' => $agenda->id,
                'title' => 'Laporan',
                'file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('menu_documents', [
            'agenda_id' => $agenda->id,
            'uploaded_by' => $teacher->id,
            'title' => 'Laporan',
        ]);
    }

    public function test_teacher_can_associate_minutes_with_an_agenda(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['nip' => 'report-teacher-2', 'role' => 'guru']);
        $secondTeacher = User::factory()->create(['nip' => 'report-teacher-3', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara',
            'url' => '/berita-acara',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);
        $agenda = $this->createAgenda($teacher, 'Ujian Sekolah', '2026-12-01');

        $this->actingAs($teacher)
            ->post(route('exam-records.store', $menu), [
                'agenda_id' => $agenda->id,
                'exam_date' => '2026-12-01',
                'start_time' => '08:00',
                'end_time' => '10:00',
                'subject' => 'Matematika',
                'room' => 'Ruang 1',
                'expected_participants' => 30,
                'present_count' => 29,
                'absent_count' => 1,
                'supervisor2_user_id' => $secondTeacher->id,
                'signature_png' => 'data:image/png;base64,'.base64_encode("\x89PNG\r\n\x1a\n".str_repeat("\0", 8)),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('exam_records', [
            'agenda_id' => $agenda->id,
            'supervisor1_user_id' => $teacher->id,
        ]);
    }

    public function test_admin_can_print_a_filtered_report_with_linked_teacher_documents_and_minutes(): void
    {
        $admin = User::factory()->create(['nip' => 'report-admin', 'role' => 'admin']);
        $teacher = User::factory()->create([
            'name' => 'Guru Pengirim',
            'nip' => '19870001',
            'role' => 'guru',
        ]);
        $menu = Menu::create([
            'title' => 'Dokumen Kegiatan',
            'url' => '/dokumen-kegiatan',
            'content_type' => 'upload',
            'is_active' => true,
        ]);
        $activity = $this->createAgenda($admin, 'Lokakarya Kurikulum', '2026-06-01');
        $this->createAgenda($admin, 'Rapat Komite', '2026-12-02');

        MenuDocument::create([
            'menu_id' => $menu->id,
            'agenda_id' => $activity->id,
            'title' => 'Laporan kegiatan',
            'content_type' => 'file',
            'file_path' => 'private/laporan.pdf',
            'original_name' => 'laporan.pdf',
            'uploaded_by' => $teacher->id,
        ]);
        MenuDocument::create([
            'menu_id' => $menu->id,
            'title' => 'Dokumen belum ditautkan',
            'content_type' => 'file',
            'file_path' => 'private/tanpa-kegiatan.pdf',
            'original_name' => 'tanpa-kegiatan.pdf',
            'uploaded_by' => $teacher->id,
            'created_at' => '2026-12-01 09:00:00',
            'updated_at' => '2026-12-01 09:00:00',
        ]);
        ExamRecord::create([
            'menu_id' => $menu->id,
            'agenda_id' => $activity->id,
            'exam_date' => '2026-06-01',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'subject' => 'Evaluasi Kurikulum',
            'room' => 'Aula',
            'expected_participants' => 25,
            'present_count' => 24,
            'absent_count' => 1,
            'absent_names' => 'Guru Absen',
            'test_notes' => 'Kegiatan berjalan lancar.',
            'supervisor1_name' => 'Pengawas Satu',
            'supervisor1_nip' => '100001',
            'supervisor2_name' => 'Pengawas Dua',
            'supervisor2_nip' => '100002',
            'supervisor2_signed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports', [
                'date_from' => '2026-07-01',
                'date_to' => '2026-12-31',
                'agenda_id' => $activity->id,
            ]))
            ->assertOk()
            ->assertSee(asset('kop.png'))
            ->assertSee('LAPORAN KEGIATAN KURIKULUM')
            ->assertSee('Lokakarya Kurikulum')
            ->assertSee('Laporan kegiatan')
            ->assertSee('Guru Pengirim')
            ->assertSee('19870001')
            ->assertSee('Evaluasi Kurikulum')
            ->assertSee('Kegiatan berjalan lancar.')
            ->assertSee('Arif Ediyanto, S.Pd., M.Pd.')
            ->assertSee('Herli Kusuma Pradana, S.Pd.')
            ->assertDontSee('Dokumen belum ditautkan');

        $this->actingAs($admin)
            ->get(route('admin.reports', [
                'date_from' => '',
                'date_to' => '',
            ]))
            ->assertOk()
            ->assertSee('Dokumen guru yang belum dikaitkan ke agenda')
            ->assertSee('Dokumen belum ditautkan');
    }

    private function createAgenda(User $creator, string $title, string $date): Agenda
    {
        return Agenda::create([
            'title' => $title,
            'date' => $date,
            'time_start' => '08:00',
            'time_end' => '10:00',
            'location' => 'Aula sekolah',
            'description' => 'Uraian '.$title,
            'category' => 'rapat',
            'created_by' => $creator->id,
        ]);
    }
}
