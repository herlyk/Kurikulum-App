<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MenuDocument extends Model
{
    use HasFactory;

    protected $fillable = ['menu_id', 'agenda_id', 'title', 'content_type', 'file_path', 'original_name', 'url', 'uploaded_by'];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    public function storageDisk(): string
    {
        return str_starts_with($this->file_path ?? '', 'private/') ? 'local' : 'public';
    }

    public function deleteStoredFile(): void
    {
        if ($this->file_path) {
            Storage::disk($this->storageDisk())->delete($this->file_path);
        }
    }
}