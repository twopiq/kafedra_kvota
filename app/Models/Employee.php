<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    public const POSITIONS = [
        'mudir', 'professor', 'dotsent', 'katta_oqituvchi',
        'assistent', 'stajyor', 'laborant', 'kabinet_mudiri',
    ];

    public const EMPLOYMENTS = ['asosiy', 'orindosh', 'soatbay'];

    protected $fillable = [
        'department_id', 'full_name', 'position', 'employment',
        'rate', 'degree', 'phone', 'email', 'notes',
    ];

    protected function casts(): array
    {
        return ['rate' => 'float'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
