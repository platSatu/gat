<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Versi bahasa lain dari sebuah event (tabel `event_translations`). */
class EventTranslation extends Model
{
    protected $fillable = ['event_id', 'locale', 'title', 'description'];
}
