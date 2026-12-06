<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'title', 'subtitle', 'description', 'image_path', 'button_label', 'button_url',
        'secondary_button_label', 'secondary_button_url', 'sort_order', 'is_visible', 'status',
    ];

    protected $casts = ['sort_order' => 'integer', 'is_visible' => 'boolean'];

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('is_visible', true);
    }
}
