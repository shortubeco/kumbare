<?php

namespace App\Models;

use App\Models\Concerns\StoresLocalTime;
use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * Tüm modellerin temel sınıfı.
 */
abstract class Model extends EloquentModel
{
    use StoresLocalTime;

    protected $guarded = ['id'];
}
