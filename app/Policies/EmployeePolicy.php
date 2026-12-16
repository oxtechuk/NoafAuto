<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Employee;

class EmployeePolicy
{
    public function viewAny(Employee $employee): bool
    {
        return $this->canManage($employee);
    }

    public function view(Employee $employee, Employee $target): bool
    {
        if ($employee->id === $target->id) {
            return true;
        }

        return $this->canManage($employee) && ($employee->isAdmin() || ! $target->isAdmin());
    }

    public function create(Employee $employee): bool
    {
        return $this->canManage($employee);
    }

    public function update(Employee $employee, Employee $target): bool
    {
        if ($employee->id === $target->id) {
            return true;
        }

        return $this->canManage($employee) && ($employee->isAdmin() || ! $target->isAdmin());
    }

    public function delete(Employee $employee, Employee $target): bool
    {
        if ($employee->id === $target->id) {
            return false;
        }

        return $this->canManage($employee) && ($employee->isAdmin() || ! $target->isAdmin());
    }

    private function canManage(Employee $employee): bool
    {
        return $employee->isAdmin() || $employee->checkPermissionTo('manage-employees', 'employee');
    }
}
