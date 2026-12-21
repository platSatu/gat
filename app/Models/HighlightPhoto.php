<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu foto dokumentasi highlight (tabel `highlight_photos`), path relatif dari folder public, mis. uploads/highlights/x.jpg. */
class HighlightPhoto extends Model
{
    protected $fillable = ['highlight_id', 'path', 'sort_order'];

    public function getUrlAttribute(): ?string
    {
        return Article::urlPublik($this->path);
    }
}
