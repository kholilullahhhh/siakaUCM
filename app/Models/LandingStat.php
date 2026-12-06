<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class LandingStat extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    public const AUTO_KEYS = [
        'students' => 'Mahasiswa',
        'lecturers' => 'Dosen',
        'faculties' => 'Fakultas',
        'study_programs' => 'Program Studi',
    ];

    protected $fillable = [
        'label', 'source_type', 'auto_key', 'manual_value', 'suffix', 'icon', 'sort_order', 'is_visible', 'status',
    ];

    protected $casts = ['sort_order' => 'integer', 'is_visible' => 'boolean'];

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('is_visible', true);
    }
}
