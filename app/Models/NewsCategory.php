<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class NewsCategory extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'slug', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function articles()
    {
        return $this->hasMany(NewsArticle::class);
    }
}
