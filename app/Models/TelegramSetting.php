<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramSetting extends Model
{
    public $timestamps = false;

    protected $casts = ['credentials' => 'encrypted:array'];

    protected $fillable = ['id', 'credentials'];

    protected $hidden = ['credentials'];
}
