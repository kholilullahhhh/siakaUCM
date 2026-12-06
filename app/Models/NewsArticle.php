<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsArticle extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'news_category_id', 'title', 'slug', 'excerpt', 'content', 'thumbnail_path', 'author_name', 'author_id',
        'status', 'is_featured', 'published_at', 'seo_title', 'seo_description', 'og_image_path',
    ];

    protected $casts = ['is_featured' => 'boolean', 'published_at' => 'datetime'];

    public function category()
    {
        return $this->belongsTo(NewsCategory::class, 'news_category_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
