<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotaSnapshot extends Model
{
    protected $fillable = ['label', 'user_id', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
