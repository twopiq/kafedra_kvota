<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Department extends Model
{
    protected $fillable = [
        'number', 'name', 'color', 'image',
        'quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function quotaRequests(): HasMany
    {
        return $this->hasMany(QuotaRequest::class);
    }

    public function imageRecord(): HasOne
    {
        return $this->hasOne(DepartmentImage::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
