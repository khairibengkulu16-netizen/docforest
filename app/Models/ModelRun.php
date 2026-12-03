<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelRun extends Model
{
    protected $fillable = ['data'];

    protected $casts = ['data' => 'array'];

    public static function latestRun(): ?self
    {
        return self::latest('id')->first();
    }
}
