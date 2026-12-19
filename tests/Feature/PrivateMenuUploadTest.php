<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateMenuUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_files_are_only_visible_to_their_owner_and_admin(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $teacher = User::factory()->create(['nip' => 'teacher-1', 'role' => 'guru']);
        $otherTeacher = User::factory()->create(['nip' => 'teacher-2', 'role' => 'guru']);
        $admin = User::factory()->create(['nip' => 'admin-1', 'role' => 'admin']);
        $menu = Menu::create([
            'title' => 'Dokumen Guru',
            'url' => '/dokumen-guru',
            'content_type' => 'upload',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->from('/dokumen-guru')
            ->post(route('menu-documents.store', $menu), [
                'title' => 'File Rahasia',
                'file' => UploadedFile::fake()->create('rahasia.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect('/dokumen-guru');

        $document = MenuDocument::firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);

        $this->actingAs($otherTeacher)
            ->get('/dokumen-guru')
            ->assertOk()
            ->assertDontSee('File Rahasia');
        $this->get(route('menu-documents.download', [$menu, $document]))->assertForbidden();

        $this->actingAs($teacher)
            ->get('/dokumen-guru')
            ->assertOk()
            ->assertSee('File Rahasia');
        $this->get(route('menu-documents.download', [$menu, $document]))->assertOk();

        $this->actingAs($admin)
            ->get('/dokumen-guru')
            ->assertOk()
            ->assertSee('File Rahasia')
            ->assertSee($teacher->name);
        $this->get(route('menu-documents.download', [$menu, $document]))->assertOk();
    }

    public function test_admin_can_search_uploaded_documents_by_document_and_uploader_details(): void
    {
        $teacher = User::factory()->create(['name' => 'Guru Pertama', 'nip' => 'teacher-filter-1', 'role' => 'guru']);
        $otherTeacher = User::factory()->create(['name' => 'Guru Kedua', 'nip' => 'teacher-filter-2', 'role' => 'guru']);
        $admin = User::factory()->create(['nip' => 'admin-filter-1', 'role' => 'admin']);
        $menu = Menu::create([
            'title' => 'Dokumen Guru',
            'url' => '/dokumen-guru',
            'content_type' => 'upload',
            'is_active' => true,
        ]);
        foreach ([
            [$teacher, 'Dokumen Pertama', 'arsip-kontrak.pdf', null],
            [$otherTeacher, 'Jadwal Kegiatan', 'jadwal.pdf', 'https://example.com/kegiatan'],
        ] as [$uploader, $title, $originalName, $url]) {
            MenuDocument::create([
                'menu_id' => $menu->id,
                'title' => $title,
                'content_type' => $url ? 'link' : 'file',
                'file_path' => $url ? null : 'private/menu-documents/'.$menu->id.'/'.str_replace(' ', '-', strtolower($title)).'.pdf',
                'original_name' => $url ? null : $originalName,
                'url' => $url,
                'uploaded_by' => $uploader->id,
            ]);
        }

        $this->actingAs($admin)
            ->get('/dokumen-guru?search=Pertama')
            ->assertOk()
            ->assertSee('Cari dokumen')
            ->assertSee('Dokumen Pertama')
            ->assertDontSee('Jadwal Kegiatan');

        $this->get('/dokumen-guru?search=arsip-kontrak')
            ->assertOk()
            ->assertSee('Dokumen Pertama')
            ->assertDontSee('Jadwal Kegiatan');

        $this->get('/dokumen-guru?search=Jadwal')
            ->assertOk()
            ->assertSee('Jadwal Kegiatan')
            ->assertDontSee('Dokumen Pertama');

        $this->get('/dokumen-guru?search=example.com')
            ->assertOk()
            ->assertSee('Jadwal Kegiatan')
            ->assertDontSee('Dokumen Pertama');

        $this->get('/dokumen-guru?search=teacher-filter-2')
            ->assertOk()
            ->assertSee('Jadwal Kegiatan')
            ->assertDontSee('Dokumen Pertama');

        $this->actingAs($teacher)
            ->get('/dokumen-guru?search=Kedua')
            ->assertOk()
            ->assertDontSee('Cari dokumen')
            ->assertSee('Dokumen Pertama')
            ->assertDontSee('Jadwal Kegiatan');
    }

    public function test_teacher_cannot_upload_to_a_non_upload_menu(): void
    {
        $teacher = User::factory()->create(['nip' => 'teacher-3', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Halaman Biasa',
            'url' => '/halaman-biasa',
            'content_type' => 'link',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->post(route('menu-documents.store', $menu), [
                'title' => 'File',
                'file' => UploadedFile::fake()->create('file.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_admin_can_create_an_upload_page_for_teachers(): void
    {
        $admin = User::factory()->create(['nip' => 'admin-2', 'role' => 'admin']);
        $teacher = User::factory()->create(['nip' => 'teacher-4', 'role' => 'guru']);

        $this->actingAs($admin)
            ->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('Halaman upload file pribadi');

        $this->post(route('admin.menus.store'), [
            'title' => 'Dokumen Eksternal',
            'content_type' => 'upload',
            'url' => 'https://example.com',
            'is_active' => '1',
        ])->assertSessionHasErrors('url');

        $this->post(route('admin.menus.store'), [
            'title' => 'Dokumen Kelas',
            'content_type' => 'upload',
            'url' => '/dokumen-kelas',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($teacher)
            ->get('/dokumen-kelas')
            ->assertOk()
            ->assertSee('Unggah File');
    }

    public function test_teacher_can_edit_and_delete_only_their_own_uploaded_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $teacher = User::factory()->create(['nip' => 'teacher-5', 'role' => 'guru']);
        $otherTeacher = User::factory()->create(['nip' => 'teacher-6', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Dokumen Guru',
            'url' => '/dokumen-guru',
            'content_type' => 'upload',
            'is_active' => true,
        ]);
        $filePath = UploadedFile::fake()->create('awal.pdf', 20, 'application/pdf')
            ->store('private/menu-documents/'.$menu->id, 'local');
        $document = MenuDocument::create([
            'menu_id' => $menu->id,
            'title' => 'Judul awal',
            'content_type' => 'file',
            'file_path' => $filePath,
            'original_name' => 'awal.pdf',
            'uploaded_by' => $teacher->id,
        ]);

        $this->actingAs($teacher)
            ->get('/dokumen-guru')
            ->assertOk()
            ->assertSee('editTask'.$document->id);

        $this->actingAs($otherTeacher)
            ->put(route('admin.menu-documents.update', [$menu, $document]), [
                'title' => 'Diubah guru lain',
            ])
            ->assertForbidden();
        $this->delete(route('admin.menu-documents.destroy', [$menu, $document]))->assertForbidden();

        $this->actingAs($teacher)
            ->put(route('admin.menu-documents.update', [$menu, $document]), [
                'title' => 'Judul baru',
                'file' => UploadedFile::fake()->create('baru.pdf', 30, 'application/pdf'),
            ])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame('Judul baru', $document->title);
        $this->assertNotSame($filePath, $document->file_path);
        Storage::disk('local')->assertMissing($filePath);
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);

        $this->delete(route('admin.menu-documents.destroy', [$menu, $document]))
            ->assertRedirect();
        Storage::disk('local')->assertMissing($document->file_path);
        $this->assertDatabaseMissing('menu_documents', ['id' => $document->id]);
    }

    public function test_admin_can_still_manage_documents_uploaded_by_teachers(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create(['nip' => 'teacher-7', 'role' => 'guru']);
        $admin = User::factory()->create(['nip' => 'admin-3', 'role' => 'admin']);
        $menu = Menu::create([
            'title' => 'Dokumen Guru',
            'url' => '/dokumen-guru',
            'content_type' => 'upload',
            'is_active' => true,
        ]);
        $document = MenuDocument::create([
            'menu_id' => $menu->id,
            'title' => 'Judul awal',
            'content_type' => 'file',
            'file_path' => UploadedFile::fake()->create('admin-edit.pdf', 20, 'application/pdf')
                ->store('private/menu-documents/'.$menu->id, 'local'),
            'original_name' => 'admin-edit.pdf',
            'uploaded_by' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.menu-documents.update', [$menu, $document]), [
                'title' => 'Judul oleh admin',
            ])
            ->assertRedirect();

        $this->assertSame('Judul oleh admin', $document->fresh()->title);
    }

    public function test_quick_access_opens_upload_menu_page(): void
    {
        $teacher = User::factory()->create(['nip' => 'teacher-8', 'role' => 'guru']);
        $menu = Menu::create([
            'title' => 'Upload Dokumen',
            'url' => '/upload-dokumen',
            'content_type' => 'upload',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('menu.open', $menu));

        $this->get(route('menu.open', $menu))
            ->assertRedirect('/upload-dokumen');

        $this->get('/upload-dokumen')
            ->assertOk()
            ->assertSee('Unggah File');
    }
}
