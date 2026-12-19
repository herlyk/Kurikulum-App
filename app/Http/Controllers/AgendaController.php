<?php
namespace App\Http\Controllers;
use App\Models\{ActivityLog, Agenda, Menu};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AgendaController extends Controller {
    private function syncStatuses(): void { Agenda::query()->each(function ($agenda) { $old = $agenda->status; $agenda->refreshStatus(); if ($old !== $agenda->status) $agenda->save(); }); }
    public function home(Request $request) { $this->syncStatuses(); return view('home', ['agendas'=>$this->filtered($request)->paginate(9)->withQueryString()]); }
    public function dashboard(Request $request) { $this->syncStatuses(); $menus=Menu::active()->with('activeChildren')->whereNull('parent_id')->orderBy('sort_order')->get(); $quickMenus=$menus->flatMap(fn (Menu $menu) => $menu->activeChildren->isNotEmpty() ? $menu->activeChildren : collect([$menu]))->filter(fn (Menu $menu) => filled($menu->url))->sortByDesc('access_count')->take(4)->values(); return view('dashboard', ['agendas'=>$this->filtered($request)->paginate(10)->withQueryString(), 'quickMenus'=>$quickMenus]); }
    public function show(Agenda $agenda) { return view('agenda.show', compact('agenda')); }
    private function filtered(Request $request) {
        return Agenda::with('creator')->when($request->filled('q'), fn($q)=>$q->where('title','like','%'.$request->q.'%'))
            ->when($request->filled('month'), fn($q)=>$q->whereMonth('date',$request->month))
            ->when($request->filled('status'), fn($q)=>$q->where('status',$request->status))
            ->when($request->filled('category'), fn($q)=>$q->where('category',$request->category))->orderByDesc('date');
    }
    public function attachment(Agenda $agenda) { abort_unless($agenda->attachment && Storage::disk('public')->exists($agenda->attachment), 404); return response()->file(Storage::disk('public')->path($agenda->attachment)); }
    public function create() { return view('agenda.form', ['agenda'=>new Agenda]); }
    public function store(Request $request) { $agenda = new Agenda($this->validated($request)); $agenda->created_by = $request->user()->id; $agenda->refreshStatus(); $agenda->save(); $this->log($request, 'tambah', $agenda); return redirect()->route('dashboard')->with('success','Agenda baru berhasil ditambahkan.'); }
    public function edit(Request $request, Agenda $agenda) { $this->authorizeOwner($request, $agenda); return view('agenda.form', compact('agenda')); }
    public function update(Request $request, Agenda $agenda) { $this->authorizeOwner($request, $agenda); $data=$this->validated($request); if ($request->hasFile('attachment') && $agenda->attachment) Storage::disk('public')->delete($agenda->attachment); $agenda->fill($data); $agenda->refreshStatus(); $agenda->save(); $this->log($request,'edit',$agenda); return redirect()->route('dashboard')->with('success','Agenda berhasil diperbarui.'); }
    public function destroy(Request $request, Agenda $agenda) { $this->authorizeOwner($request, $agenda); if ($agenda->attachment) Storage::disk('public')->delete($agenda->attachment); $this->log($request,'hapus',$agenda); $agenda->delete(); return back()->with('success','Agenda berhasil dihapus.'); }
    private function authorizeOwner(Request $request, Agenda $agenda): void { abort_unless($request->user()->isAdmin() || $agenda->created_by === $request->user()->id, 403, 'Anda hanya dapat mengelola agenda sendiri.'); }
    private function validated(Request $request): array {         $data=$request->validate(['title'=>'required|string|max:200','date'=>'required|date','date_end'=>'required|date|after_or_equal:date','time_start'=>'required','time_end'=>'required|after:time_start','location'=>'required|string|max:100','description'=>'required|string','category'=>'required|in:akademik,eskul,rapat,kegiatan_khusus,lainnya','attachment'=>'nullable|file|max:5120|mimes:pdf,doc,docx,xls,xlsx,jpg,png','link'=>'nullable|url']); if ($request->hasFile('attachment')) $data['attachment']=$request->file('attachment')->store('attachments','public'); return $data; }
    private function log(Request $request, string $action, Agenda $agenda): void { ActivityLog::create(['user_id'=>$request->user()->id,'action'=>$action,'agenda_id'=>$agenda->id,'details'=>ucfirst($action).' agenda: '.$agenda->title]); }
}
