<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agenda extends Model
{
    use HasFactory;
    protected $table = 'agenda';
    protected $fillable = ['title','date','date_end','time_start','time_end','location','description','category','status','attachment','link','created_by'];
    protected $casts = ['date' => 'date','date_end' => 'date'];
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function documents(): HasMany { return $this->hasMany(MenuDocument::class); }
    public function examRecords(): HasMany { return $this->hasMany(ExamRecord::class); }
    public function refreshStatus(): void
    {
        $now = now(); $start = Carbon::parse($this->date->format('Y-m-d').' '.$this->time_start); $end = Carbon::parse(($this->date_end ?? $this->date)->format('Y-m-d').' '.$this->time_end);
        $this->status = $now->lt($start) ? 'akan_datang' : ($now->lte($end) ? 'berlangsung' : 'selesai');
    }
}
