<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    protected $fillable = ['kind', 'method', 'status', 'size', 'note', 'user_id', 'data'];
    protected $hidden = ['data'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
