<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Versi bahasa lain dari sebuah event (tabel `upcoming_event_translations`). */
class EventTranslation extends Model
{
    protected $table = 'upcoming_event_translations';

    protected $fillable = ['event_id', 'locale', 'title', 'description'];
}
