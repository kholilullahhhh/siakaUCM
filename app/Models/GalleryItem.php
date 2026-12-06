<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'gallery_category_id', 'title', 'description', 'image_path', 'sort_order', 'is_visible', 'status',
    ];

    protected $casts = ['sort_order' => 'integer', 'is_visible' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(GalleryCategory::class, 'gallery_category_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('is_visible', true);
    }
}
