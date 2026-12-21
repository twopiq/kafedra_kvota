<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotaRequest extends Model
{
    protected $fillable = ['department_id', 'user_id', 'payload', 'reason', 'status', 'decided_by', 'decision_note', 'decided_at'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'decided_at' => 'datetime'];
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
