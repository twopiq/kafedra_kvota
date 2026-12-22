<?php

namespace App\Models;

use App\Observers\EmployeeObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(EmployeeObserver::class)]
class Employee extends Model
{
    use SoftDeletes;

    public const POSITIONS = [
        'mudir', 'professor', 'dotsent', 'katta_oqituvchi',
        'assistent', 'stajyor', 'laborant', 'kabinet_mudiri',
    ];

    public const EMPLOYMENTS = ['asosiy', 'orindosh', 'soatbay'];

    protected $fillable = [
        'department_id', 'full_name', 'position', 'employment',
        'rate', 'degree', 'salary', 'phone', 'email', 'notes', 'is_active', 'is_public',
    ];

    protected function casts(): array
    {
        return ['rate' => 'float', 'is_active' => 'boolean', 'is_public' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
