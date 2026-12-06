<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class NavigationItem extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'parent_id', 'location', 'label', 'url', 'route_name', 'target', 'sort_order', 'is_visible', 'status',
    ];

    protected $casts = ['sort_order' => 'integer', 'is_visible' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(NavigationItem::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(NavigationItem::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('is_visible', true);
    }
}
