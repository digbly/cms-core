<?php

namespace Digbly\Core\Models;

use Illuminate\Database\Eloquent\Model;

class SettingTranslation extends Model
{
    protected $table = 'setting_translations';

    protected $fillable = [
        'locale',
        'lang_value',
    ];
}
