<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ActivityLog extends Model {
    public const UPDATED_AT = null;
    protected $fillable = ['user_id','action','agenda_id','details'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function agenda(): BelongsTo { return $this->belongsTo(Agenda::class); }
}
