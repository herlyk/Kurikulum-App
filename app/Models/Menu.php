<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Menu extends Model {
    protected $fillable = ['parent_id','title','url','content_type','file_path','original_name','icon','sort_order','is_active','access_count'];
    protected $casts = ['is_active'=>'boolean','access_count'=>'integer'];
    public function parent(): BelongsTo { return $this->belongsTo(self::class,'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class,'parent_id')->orderBy('sort_order'); }
    public function activeChildren(): HasMany { return $this->children()->where('is_active',true); }
    public function documents(): HasMany { return $this->hasMany(MenuDocument::class); }
    public function examRecords(): HasMany { return $this->hasMany(ExamRecord::class); }
    public function scopeActive($query) { return $query->where('is_active',true); }
}
