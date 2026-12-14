<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nama & keterangan kategori artikel dalam bahasa lain (tabel `category_translations`). */
class CategoryTranslation extends Model
{
    protected $fillable = ['category_id', 'locale', 'name', 'description'];
}
