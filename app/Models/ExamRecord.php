<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamRecord extends Model
{
    protected $fillable = [
        'menu_id',
        'agenda_id',
        'exam_date',
        'start_time',
        'end_time',
        'subject',
        'room',
        'expected_participants',
        'present_count',
        'absent_count',
        'absent_names',
        'test_notes',
        'supervisor1_user_id',
        'supervisor1_name',
        'supervisor1_nip',
        'supervisor1_signature_path',
        'supervisor2_user_id',
        'supervisor2_name',
        'supervisor2_nip',
        'supervisor2_signature_path',
        'supervisor2_signed_at',
        'last_admin_edited_by_user_id',
        'last_admin_edited_at',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'supervisor2_signed_at' => 'datetime',
            'last_admin_edited_at' => 'datetime',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    public function supervisor1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor1_user_id');
    }

    public function supervisor2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor2_user_id');
    }

    public function lastAdminEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_admin_edited_by_user_id');
    }
}
