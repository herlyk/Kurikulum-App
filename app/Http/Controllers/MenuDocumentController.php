<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\MenuDocument;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class MenuDocumentController extends Controller
{
    public function store(Request $request, Menu $menu)
    {
        $this->authorizeUploader($request, $menu);
        $data = $this->validated($request, !$request->user()->isAdmin());
        $file = $request->file('file');
        $disk = $request->user()->isAdmin() ? 'public' : 'local';
        $directory = $disk === 'local' ? 'private/menu-documents/'.$menu->id : 'menu-documents/'.$menu->id;
        $filePath = $file?->store($directory, $disk);
        abort_if($file && !$filePath, 500, 'File gagal disimpan.');

        MenuDocument::create([
            'menu_id' => $menu->id,
            'agenda_id' => $data['agenda_id'] ?? null,
            'title' => $data['title'],
            'content_type' => $file ? 'file' : 'link',
            'file_path' => $filePath,
            'original_name' => $file?->getClientOriginalName(),
            'url' => $file ? null : $data['url'],
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function update(Request $request, Menu $menu, MenuDocument $document)
    {
        $this->authorizeManager($request, $menu, $document);
        $isTeacher = !$request->user()->isAdmin();
        $data = $this->validated($request, teacherUpload: $isTeacher, updating: true);

        $document->title = $data['title'];
        if (array_key_exists('agenda_id', $data)) {
            $document->agenda_id = $data['agenda_id'];
        }
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $disk = $isTeacher ? 'local' : $document->storageDisk();
            $directory = $disk === 'local' ? 'private/menu-documents/'.$menu->id : 'menu-documents/'.$menu->id;
            $filePath = $file->store($directory, $disk);
            abort_unless($filePath, 500, 'File gagal disimpan.');
            if ($document->file_path) $document->deleteStoredFile();
            $document->content_type = 'file';
            $document->file_path = $filePath;
            $document->original_name = $file->getClientOriginalName();
            $document->url = null;
        } elseif (filled($data['url'] ?? null)) {
            if ($document->file_path) $document->deleteStoredFile();
            $document->content_type = 'link';
            $document->file_path = null;
            $document->original_name = null;
            $document->url = $data['url'];
        }
        $document->save();

        return back()->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Menu $menu, MenuDocument $document)
    {
        $this->authorizeManager($request, $menu, $document);
        $document->deleteStoredFile();
        $document->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function download(Request $request, Menu $menu, MenuDocument $document)
    {
        $this->authorizeDownload($request, $document);
        $this->ensureBelongsToMenu($document, $menu);
        abort_unless($document->content_type === 'file' && $document->file_path, 404);
        $disk = $document->storageDisk();
        abort_unless(Storage::disk($disk)->exists($document->file_path), 404);

        return Storage::disk($disk)->download($document->file_path, $document->original_name);
    }

    private function validated(Request $request, bool $teacherUpload = false, bool $updating = false): array
    {
        $hasContent = $request->hasFile('file') || (!$teacherUpload && filled($request->input('url')));
        $rules = [
            'agenda_id' => ['nullable', 'integer', 'exists:agenda,id'],
            'title' => ['required', 'string', 'max:200'],
            'file' => ['nullable', Rule::requiredIf(!$updating && !$hasContent), 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip'],
        ];
        if (!$teacherUpload) {
            $rules['url'] = ['nullable', Rule::requiredIf(!$updating && !$hasContent), 'url', 'max:500'];
        } else {
            $rules['url'] = ['prohibited'];
        }

        return $request->validate($rules);
    }

    private function ensureBelongsToMenu(MenuDocument $document, Menu $menu): void
    {
        abort_unless($document->menu_id === $menu->id, 404);
    }

    private function authorizeUploader(Request $request, Menu $menu): void
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'guru'], true), 403);
        if (!$user->isAdmin()) {
            abort_unless($menu->is_active && $menu->content_type === 'upload', 403);
        }
    }

    private function authorizeDownload(Request $request, MenuDocument $document): void
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'guru'], true), 403);
        abort_unless(
            $user->isAdmin() || $document->uploaded_by === $user->id || $document->uploader?->isAdmin(),
            403
        );
    }

    private function authorizeManager(Request $request, Menu $menu, MenuDocument $document): void
    {
        $this->ensureBelongsToMenu($document, $menu);
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'guru'], true), 403);

        if (!$user->isAdmin()) {
            abort_unless(
                $document->uploaded_by === $user->id
                    && $menu->is_active
                    && $menu->content_type === 'upload',
                403
            );
        }
    }

}