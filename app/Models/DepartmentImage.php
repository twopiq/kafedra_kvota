<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepartmentImage extends Model
{
    protected $fillable = ['department_id', 'mime', 'data'];
}
