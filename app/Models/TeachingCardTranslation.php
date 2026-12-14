<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Versi bahasa lain dari sebuah kartu Pengajaran (tabel `teaching_card_translations`). */
class TeachingCardTranslation extends Model
{
    protected $fillable = ['teaching_card_id', 'locale', 'title', 'description', 'button_text'];
}
