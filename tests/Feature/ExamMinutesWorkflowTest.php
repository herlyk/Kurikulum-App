<?php

namespace Tests\Feature;

use App\Models\ExamRecord;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExamMinutesWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_identity_is_filled_from_login_and_record_is_only_visible_to_its_supervisors(): void
    {
        Storage::fake('local');
        $supervisor1 = User::factory()->create([
            'name' => 'Guru Pertama',
            'nip' => '111111',
            'role' => 'guru',
        ]);
        $supervisor2 = User::factory()->create([
            'name' => 'Guru Kedua',
            'nip' => '222222',
            'role' => 'guru',
        ]);
        $otherTeacher = User::factory()->create([
            'name' => 'Guru Lain',
            'nip' => '333333',
            'role' => 'guru',
        ]);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-ujian',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);

        $this->actingAs($supervisor1)
            ->get('/berita-acara-ujian')
            ->assertOk()
            ->assertSee('Guru Pertama — NIP 111111')
            ->assertSee('Guru Kedua — NIP 222222')
            ->assertSee('Guru Lain — NIP 333333');

        $this->actingAs($supervisor1)
            ->from('/berita-acara-ujian')
            ->post(route('exam-records.store', $menu), array_merge(
                $this->recordInput($supervisor2->id),
                ['supervisor1_name' => 'Identitas Palsu', 'supervisor1_nip' => '000000']
            ))
            ->assertRedirect('/berita-acara-ujian')
            ->assertSessionHas('success');

        $record = ExamRecord::firstOrFail();
        $this->assertSame($supervisor1->id, $record->supervisor1_user_id);
        $this->assertSame('Guru Pertama', $record->supervisor1_name);
        $this->assertSame('111111', $record->supervisor1_nip);
        $this->assertSame($supervisor2->id, $record->supervisor2_user_id);
        $this->assertSame('Guru Kedua', $record->supervisor2_name);
        Storage::disk('local')->assertExists($record->supervisor1_signature_path);

        $this->actingAs($otherTeacher)
            ->get('/berita-acara-ujian')
            ->assertOk()
            ->assertDontSee('Ruang 1')
            ->assertDontSee('Peserta Tidak Hadir')
            ->assertDontSee('Ujian berjalan lancar.');

        $this->actingAs($supervisor2)
            ->get('/berita-acara-ujian')
            ->assertOk()
            ->assertSee('Periksa dan sahkan berita acara');
    }

    public function test_only_assigned_second_supervisor_can_sign_and_signature_is_private(): void
    {
        Storage::fake('local');
        $supervisor1 = User::factory()->create(['nip' => '444444', 'role' => 'guru']);
        $supervisor2 = User::factory()->create(['nip' => '555555', 'role' => 'guru']);
        $otherTeacher = User::factory()->create(['nip' => '666666', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-ujian',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);

        $this->actingAs($supervisor1)
            ->post(route('exam-records.store', $menu), $this->recordInput($supervisor2->id))
            ->assertRedirect();
        $record = ExamRecord::firstOrFail();

        $this->actingAs($otherTeacher)
            ->post(route('exam-records.sign', $record), ['signature_png' => $this->signature()])
            ->assertForbidden();
        $this->actingAs($supervisor1)
            ->post(route('exam-records.sign', $record), ['signature_png' => $this->signature()])
            ->assertForbidden();

        $this->actingAs($supervisor2)
            ->from('/berita-acara-ujian')
            ->post(route('exam-records.sign', $record), ['signature_png' => $this->signature()])
            ->assertRedirect('/berita-acara-ujian')
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertNotNull($record->supervisor2_signed_at);
        Storage::disk('local')->assertExists($record->supervisor2_signature_path);

        $this->get(route('exam-records.signature', [$record, 2]))->assertOk();
        $this->actingAs($otherTeacher)
            ->get(route('exam-records.signature', [$record, 1]))
            ->assertForbidden();

        $this->actingAs($supervisor2)
            ->post(route('exam-records.sign', $record), ['signature_png' => $this->signature()])
            ->assertStatus(409);
    }

    public function test_teacher_cannot_assign_themselves_as_second_supervisor_or_forge_their_identity(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'name' => 'Guru Login',
            'nip' => '777777',
            'role' => 'guru',
        ]);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-ujian',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->from('/berita-acara-ujian')
            ->post(route('exam-records.store', $menu), array_merge(
                $this->recordInput($teacher->id),
                ['supervisor1_name' => 'Identitas Palsu', 'supervisor1_nip' => '000000']
            ))
            ->assertSessionHasErrors('supervisor2_user_id');

        $this->assertDatabaseCount('exam_records', 0);
    }

    public function test_admin_can_create_and_quick_open_an_exam_minutes_menu(): void
    {
        $admin = User::factory()->create(['nip' => 'admin-1', 'role' => 'admin']);
        $teacher = User::factory()->create(['nip' => '888888', 'role' => 'guru']);

        $this->actingAs($admin)
            ->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('Form berita acara ujian');

        $this->post(route('admin.menus.store'), [
            'title' => 'Berita Acara Ujian',
            'content_type' => 'exam_minutes',
            'url' => '/berita-acara-admin',
            'is_active' => '1',
        ])->assertRedirect();

        $menu = Menu::where('url', '/berita-acara-admin')->firstOrFail();
        $this->actingAs($teacher)
            ->get(route('menu.open', $menu))
            ->assertRedirect('/berita-acara-admin');
        $this->get('/berita-acara-admin')
            ->assertOk()
            ->assertSee('Buat berita acara')
            ->assertSee($teacher->name);
    }

    public function test_admin_can_filter_exam_minutes_by_room_and_date_range(): void
    {
        $admin = User::factory()->create(['nip' => 'admin-filter-1', 'role' => 'admin']);
        $teacher = User::factory()->create(['nip' => 'teacher-filter-1', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-admin-filter',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);
        $recordData = [
            'menu_id' => $menu->id,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'expected_participants' => 30,
            'present_count' => 29,
            'absent_count' => 1,
            'supervisor1_user_id' => $teacher->id,
            'supervisor1_name' => 'Pengawas Satu',
            'supervisor1_nip' => '100001',
            'supervisor2_name' => 'Pengawas Dua',
            'supervisor2_nip' => '100002',
        ];
        foreach ([
            ['2026-11-12', 'Ruang 1', 'Cocok pertama'],
            ['2026-11-13', 'Ruang 1', 'Cocok kedua'],
            ['2026-11-14', 'Ruang 1', 'Tanggal tidak cocok'],
            ['2026-11-12', 'Ruang 10', 'Ruang 10 tidak cocok'],
            ['2026-11-12', 'Ruang 11', 'Ruang 11 tidak cocok'],
            ['2026-11-13', 'Ruang 12', 'Ruang 12 tidak cocok'],
            ['2026-11-13', 'Ruang 13', 'Ruang 13 tidak cocok'],
            ['2026-11-12', 'Ruang 14', 'Ruang 14 tidak cocok'],
        ] as [$date, $room, $notes]) {
            ExamRecord::create(array_merge($recordData, [
                'exam_date' => $date,
                'room' => $room,
                'test_notes' => $notes,
            ]));
        }

        $this->actingAs($admin)
            ->get('/berita-acara-admin-filter?filter_room=Ruang+1&date_from=2026-11-12&date_to=2026-11-13')
            ->assertOk()
            ->assertSee('Filter berita acara')
            ->assertSee('Unduh semua')
            ->assertSee(route('admin.exam-records.download-all', $menu), false)
            ->assertSee('Cocok pertama')
            ->assertSee('Cocok kedua')
            ->assertDontSee('Tanggal tidak cocok')
            ->assertDontSee('Ruang 10 tidak cocok')
            ->assertDontSee('Ruang 11 tidak cocok')
            ->assertDontSee('Ruang 12 tidak cocok')
            ->assertDontSee('Ruang 13 tidak cocok')
            ->assertDontSee('Ruang 14 tidak cocok')
            ->assertSee('value="Ruang 1"', false)
            ->assertSee('value="2026-11-12"', false)
            ->assertSee('value="2026-11-13"', false);

        $this->actingAs($teacher)
            ->get('/berita-acara-admin-filter?filter_room=TidakAda&date_from=2026-11-20')
            ->assertOk()
            ->assertDontSee('Filter berita acara')
            ->assertSee('Cocok pertama')
            ->assertSee('Tanggal tidak cocok')
            ->assertSee('Ruang 10 tidak cocok');
    }

    public function test_exam_minutes_are_paginated_ten_records_at_a_time(): void
    {
        $admin = User::factory()->create(['nip' => 'admin-pagination-1', 'role' => 'admin']);
        $teacher = User::factory()->create(['nip' => 'teacher-pagination-1', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-pagination',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);
        $recordData = [
            'menu_id' => $menu->id,
            'exam_date' => '2026-11-12',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room' => 'Ruang Pagination',
            'expected_participants' => 30,
            'present_count' => 29,
            'absent_count' => 1,
            'supervisor1_user_id' => $teacher->id,
            'supervisor1_name' => 'Pengawas Satu',
            'supervisor1_nip' => '100001',
            'supervisor2_name' => 'Pengawas Dua',
            'supervisor2_nip' => '100002',
        ];
        foreach (range(1, 11) as $index) {
            ExamRecord::create(array_merge($recordData, [
                'test_notes' => 'Catatan paginasi '.$index,
                'created_at' => now()->subMinutes($index),
                'updated_at' => now()->subMinutes($index),
            ]));
        }

        $this->actingAs($admin)
            ->get('/berita-acara-pagination')
            ->assertOk()
            ->assertSee('Catatan paginasi 1')
            ->assertSee('Catatan paginasi 10')
            ->assertDontSee('Catatan paginasi 11')
            ->assertSee('page=2');

        $this->get('/berita-acara-pagination?page=2')
            ->assertOk()
            ->assertSee('Catatan paginasi 11')
            ->assertDontSee('Catatan paginasi 10');
    }

    public function test_deleting_exam_minutes_menu_removes_private_signature_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['nip' => 'admin-2', 'role' => 'admin']);
        $supervisor1 = User::factory()->create(['nip' => '999991', 'role' => 'guru']);
        $supervisor2 = User::factory()->create(['nip' => '999992', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-hapus',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);

        $this->actingAs($supervisor1)
            ->post(route('exam-records.store', $menu), $this->recordInput($supervisor2->id))
            ->assertRedirect();
        $record = ExamRecord::firstOrFail();
        Storage::disk('local')->assertExists($record->supervisor1_signature_path);

        $this->actingAs($admin)
            ->delete(route('admin.menus.destroy', $menu))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($record->supervisor1_signature_path);
        $this->assertDatabaseMissing('exam_records', ['id' => $record->id]);
    }

    public function test_admin_can_edit_and_print_a_record_while_preserving_signatures_and_recording_the_edit(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['name' => 'Admin Penguji', 'nip' => 'admin-3', 'role' => 'admin']);
        $supervisor1 = User::factory()->create(['nip' => '999993', 'role' => 'guru']);
        $supervisor2 = User::factory()->create(['nip' => '999994', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara PSAJ',
            'url' => '/berita-acara-admin-action',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);

        $this->actingAs($supervisor1)
            ->post(route('exam-records.store', $menu), $this->recordInput($supervisor2->id))
            ->assertRedirect();
        $record = ExamRecord::firstOrFail();
        $this->actingAs($supervisor2)
            ->post(route('exam-records.sign', $record), ['signature_png' => $this->signature()])
            ->assertRedirect();
        $record->refresh();
        $firstSignature = $record->supervisor1_signature_path;
        $secondSignature = $record->supervisor2_signature_path;
        $signedAt = $record->supervisor2_signed_at;

        $this->actingAs($admin)
            ->put(route('admin.exam-records.update', $record), [
                'exam_date' => '2026-11-13',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'subject' => 'Bahasa Indonesia',
                'room' => 'Ruang Koreksi',
                'expected_participants' => 31,
                'present_count' => 30,
                'absent_count' => 1,
                'absent_names' => 'Peserta Koreksi',
                'test_notes' => 'Catatan dikoreksi admin.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertSame('Bahasa Indonesia', $record->subject);
        $this->assertSame('Ruang Koreksi', $record->room);
        $this->assertSame($firstSignature, $record->supervisor1_signature_path);
        $this->assertSame($secondSignature, $record->supervisor2_signature_path);
        $this->assertSame($signedAt->timestamp, $record->supervisor2_signed_at->timestamp);
        $this->assertSame($admin->id, $record->last_admin_edited_by_user_id);
        $this->assertNotNull($record->last_admin_edited_at);

        $this->get('/berita-acara-admin-action')
            ->assertOk()
            ->assertSee('modal-dialog-scrollable')
            ->assertSee('Tanda tangan yang ditampilkan berasal dari sebelum perubahan ini.');

        $this->get(route('admin.exam-records.print', $record))
            ->assertOk()
            ->assertSee('Cetak / Simpan sebagai PDF')
            ->assertSee(asset('kop.png'))
            ->assertSee('<h1>BERITA ACARA PSAJ</h1>', false)
            ->assertSee('Bahasa Indonesia')
            ->assertSee('Ruang Koreksi')
            ->assertSee('Tanda tangan yang ditampilkan berasal dari sebelum perubahan ini.');

        $this->actingAs($supervisor1)
            ->get(route('admin.exam-records.print', $record))
            ->assertForbidden();
    }

    public function test_admin_can_delete_an_exam_record_and_its_private_signatures(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['nip' => 'admin-4', 'role' => 'admin']);
        $supervisor1 = User::factory()->create(['nip' => '999995', 'role' => 'guru']);
        $supervisor2 = User::factory()->create(['nip' => '999996', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-delete',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);

        $this->actingAs($supervisor1)
            ->post(route('exam-records.store', $menu), $this->recordInput($supervisor2->id))
            ->assertRedirect();
        $record = ExamRecord::firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.exam-records.destroy', $record))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($record->supervisor1_signature_path);
        $this->assertDatabaseMissing('exam_records', ['id' => $record->id]);
    }

    public function test_admin_can_download_all_filtered_exam_minutes_as_a_zip_of_pdfs(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['nip' => 'admin-bulk', 'role' => 'admin']);
        $teacher = User::factory()->create(['nip' => 'teacher-bulk', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Berita Acara Ujian',
            'url' => '/berita-acara-admin-bulk',
            'content_type' => 'exam_minutes',
            'is_active' => true,
        ]);
        $recordData = [
            'menu_id' => $menu->id,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'expected_participants' => 30,
            'present_count' => 29,
            'absent_count' => 1,
            'supervisor1_user_id' => $teacher->id,
            'supervisor1_name' => 'Pengawas Satu',
            'supervisor1_nip' => '100001',
            'supervisor2_name' => 'Pengawas Dua',
            'supervisor2_nip' => '100002',
        ];
        $matchingRecords = collect([
            ['2026-11-12', 'Ruang 1'],
            ['2026-11-13', 'Ruang 1'],
        ])->map(fn ($data) => ExamRecord::create(array_merge($recordData, [
            'exam_date' => $data[0],
            'room' => $data[1],
        ])));
        $excludedRecord = ExamRecord::create(array_merge($recordData, [
            'exam_date' => '2026-11-12',
            'room' => 'Ruang 10',
        ]));

        $response = $this->actingAs($admin)
            ->get(route('admin.exam-records.download-all', $menu).'?filter_room=Ruang+1&date_from=2026-11-12&date_to=2026-11-13');

        $response->assertOk()
            ->assertHeader('content-type', 'application/zip')
            ->assertDownload('berita-acara-ujian-berita-acara.zip');

        $zipData = $response->streamedContent();
        $this->assertStringStartsWith("PK\x03\x04", $zipData);
        $this->assertSame(2, substr_count($zipData, "PK\x01\x02"));
        foreach ($matchingRecords as $record) {
            $this->assertStringContainsString(sprintf(
                'berita-acara-%s-%s-ruang-1.pdf',
                $record->id,
                $record->exam_date->format('Y-m-d')
            ), $zipData);
        }
        $this->assertStringNotContainsString('berita-acara-'.$excludedRecord->id.'-', $zipData);

        $otherTeacher = User::factory()->create(['nip' => 'teacher-bulk-other', 'role' => 'guru']);
        $this->actingAs($otherTeacher)
            ->get(route('admin.exam-records.download-all', $menu))
            ->assertForbidden();
    }

    private function recordInput(int $supervisor2Id): array
    {
        return [
            'exam_date' => '2026-11-12',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'subject' => 'Matematika',
            'room' => 'Ruang 1',
            'expected_participants' => 30,
            'present_count' => 29,
            'absent_count' => 1,
            'absent_names' => 'Peserta Tidak Hadir',
            'test_notes' => 'Ujian berjalan lancar.',
            'supervisor2_user_id' => $supervisor2Id,
            'signature_png' => $this->signature(),
        ];
    }

    private function signature(): string
    {
        return 'data:image/png;base64,'.base64_encode("\x89PNG\r\n\x1a\n".str_repeat("\0", 8));
    }
}
