<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Versi bahasa lain dari sebuah pelayanan (tabel `ministry_page_translations`). */
class MinistryPageTranslation extends Model
{
    protected $fillable = ['ministry_page_id', 'locale', 'name', 'tagline', 'excerpt', 'description', 'button_text'];
}
