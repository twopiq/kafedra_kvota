<?php

namespace App\Observers;

use App\Models\Employee;
use App\Support\Audit;

class EmployeeObserver
{
    public function created(Employee $e): void
    {
        Audit::record('employee.created', $e->full_name, 'employee', $e->id, $e->department_id,
            ['new' => $e->only(['full_name', 'position', 'employment', 'rate', 'is_active'])]);
    }

    public function updated(Employee $e): void
    {
        $dirty = Audit::clean($e->getDirty());
        if (! $dirty) {
            return;
        }
        $old = array_intersect_key($e->getOriginal(), $dirty);
        Audit::record('employee.updated', $e->full_name, 'employee', $e->id, $e->department_id, ['old' => $old, 'new' => $dirty]);
    }

    public function deleted(Employee $e): void
    {
        Audit::record('employee.archived', $e->full_name, 'employee', $e->id, $e->department_id);
    }

    public function restored(Employee $e): void
    {
        Audit::record('employee.restored', $e->full_name, 'employee', $e->id, $e->department_id);
    }

    public function forceDeleted(Employee $e): void
    {
        Audit::record('employee.purged', $e->full_name, 'employee', $e->id, $e->department_id);
    }
}
