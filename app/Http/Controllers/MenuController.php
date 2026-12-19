<?php
namespace App\Http\Controllers;
use App\Models\Menu;
use App\Models\MenuDocument;
use App\Models\ExamRecord;
use App\Models\Agenda;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class MenuController extends Controller {
    public function index() { return view('admin.menus',['menus'=>Menu::with('children')->whereNull('parent_id')->orderBy('sort_order')->get(),'parents'=>Menu::whereNull('parent_id')->orderBy('title')->get()]); }
    public function page(Request $request, string $path) {
        $url='/'.trim($path,'/');
        $menu=Menu::where('url',$url)->whereIn('content_type',['link','upload','exam_minutes'])->where('is_active',true)->firstOrFail();
        $menu->increment('access_count');
        if ($menu->content_type === 'exam_minutes') {
            $user = $request->user();
            $filters = $user->isAdmin()
                ? $request->validate([
                    'filter_room' => ['nullable', 'string', 'max:100'],
                    'date_from' => ['nullable', 'date'],
                    'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
                ])
                : [];

            $records = ExamRecord::with('lastAdminEditor')
                ->where('menu_id', $menu->id)
                ->when(!$user->isAdmin(), fn ($query) => $query->where(
                    fn ($query) => $query->where('supervisor1_user_id', $user->id)
                        ->orWhere('supervisor2_user_id', $user->id)
                ))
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
                ->paginate(10)
                ->withQueryString();

            return view('menu.exam-minutes', [
                'menu' => $menu,
                'records' => $records,
                'teachers' => User::where('role', 'guru')->orderBy('name')->get(['id', 'name', 'nip']),
                'agendas' => Agenda::orderByDesc('date')
                    ->get(['id', 'title', 'date']),
                'filters' => $filters,
            ]);
        }
        $isAdmin = $request->user()->isAdmin();
        $search = $isAdmin
            ? $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null
            : null;
        $tasks=MenuDocument::where('menu_id',$menu->id)->with('uploader')->when(
            !$isAdmin,
            fn ($query) => $query->where(function ($query) use ($request) {
                $query->where('uploaded_by',$request->user()->id)
                    ->orWhereHas('uploader',fn ($uploader) => $uploader->where('role','admin'));
            })
        )->when(
            filled($search),
            fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('original_name', 'like', '%'.$search.'%')
                    ->orWhere('url', 'like', '%'.$search.'%')
                    ->orWhereHas('uploader', fn ($uploader) => $uploader
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nip', 'like', '%'.$search.'%'));
            })
        )->latest()->get();
        return view('menu.page', [
            'menu' => $menu,
            'tasks' => $tasks,
            'search' => $search,
            'agendas' => Agenda::orderByDesc('date')
                ->get(['id', 'title', 'date']),
        ]);
    }
    public function open(Menu $menu) {
        abort_unless($menu->is_active && (
            ($menu->content_type === 'file' && filled($menu->file_path))
            || (in_array($menu->content_type, ['link', 'upload', 'exam_minutes'], true) && filled($menu->url))
        ), 404);
        $menu->increment('access_count');
        if ($menu->content_type === 'file') {
            abort_unless(Storage::disk('public')->exists($menu->file_path), 404);
            return Storage::disk('public')->download($menu->file_path, $menu->original_name);
        }
        if (in_array($menu->content_type, ['upload', 'exam_minutes'], true)) {
            abort_unless(str_starts_with($menu->url, '/') && !str_starts_with($menu->url, '//'), 404);
            return redirect($menu->url);
        }
        return redirect()->away($menu->url);
    }
    public function store(Request $request) { $menu = new Menu($this->validated($request)); $menu->save(); return back()->with('success','Menu berhasil ditambahkan.'); }
    public function update(Request $request, Menu $menu) { $data=$this->validated($request,$menu); if ($menu->file_path && ($request->hasFile('file') || $data['content_type'] !== 'file')) Storage::disk('public')->delete($menu->file_path); $menu->update($data); return back()->with('success','Menu berhasil diperbarui.'); }
    public function destroy(Menu $menu) {
        if ($menu->file_path) Storage::disk('public')->delete($menu->file_path);
        foreach ($menu->documents as $document) $document->deleteStoredFile();
        foreach ($menu->examRecords as $record) {
            foreach ([$record->supervisor1_signature_path, $record->supervisor2_signature_path] as $path) {
                if ($path) Storage::disk('local')->delete($path);
            }
        }
        $menu->delete();
        return back()->with('success','Menu berhasil dihapus.');
    }
    private function validated(Request $request, ?Menu $menu=null): array {
        $fileRules=['nullable','file','max:10240','mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,jpg,jpeg,png'];
        if (!$menu?->file_path) $fileRules[]='required_if:content_type,file';
        $data=$request->validate([
            'parent_id'=>['nullable','integer','exists:menus,id'],
            'title'=>['required','string','max:100'],
            'content_type'=>['nullable','in:none,link,file,upload,exam_minutes'],
            'url'=>['nullable','required_if:content_type,link,upload,exam_minutes','string','max:500'],
            'file'=>$fileRules,
            'icon'=>['nullable','string','max:100'],
            'sort_order'=>['nullable','integer','min:0'],
            'is_active'=>['nullable','boolean'],
        ]);
        if (in_array(($data['content_type'] ?? null), ['upload', 'exam_minutes'], true)) {
            $request->validate([
                'url'=>[function ($attribute, $value, $fail) {
                    if (!str_starts_with($value, '/') || str_starts_with($value, '//')) {
                        $fail('Alamat halaman harus berupa path internal, misalnya /dokumen-guru.');
                    }
                }],
            ]);
        }
        abort_if($menu && (int)($data['parent_id'] ?? 0)===$menu->id,422,'Menu tidak dapat menjadi induknya sendiri.');
        $data['is_active']=$request->boolean('is_active');
        $data['sort_order']=$data['sort_order']??0;
        $data['content_type']=$data['content_type']??'none';
        if ($request->hasFile('file')) {
            $file=$request->file('file');
            $data['file_path']=$file->store('menu-pages','public');
            $data['original_name']=$file->getClientOriginalName();
        }
        unset($data['file']);
        if ($data['content_type'] === 'file') {
            $data['url']=null;
            if (!$request->hasFile('file') && $menu?->file_path) {
                $data['file_path']=$menu->file_path;
                $data['original_name']=$menu->original_name;
            }
        } elseif (in_array($data['content_type'], ['link', 'upload', 'exam_minutes'], true)) {
            $data['file_path']=null;
            $data['original_name']=null;
        } else {
            $data['url']=null;
            $data['file_path']=null;
            $data['original_name']=null;
        }
        return $data;
    }
}
