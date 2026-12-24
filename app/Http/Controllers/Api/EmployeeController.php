<?php

namespace App\Http\Controllers\Api;

use App\Models\Employee;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Employee::with(['branch', 'user'])->latest();

        if ($user && ! $user->canSeeAllBranches()) {
            $branchId = $user->branchId();
            if ($branchId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('branch_id', $branchId);
            }
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (Employee $emp) => $this->appendPortalFields($emp));

        return $this->paginatedResponse($paginator, 'Employees retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_code' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('employees', 'employee_code')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['required', 'date'],
            'employee_type' => ['nullable', 'string', 'max:50'],
            'salary' => ['required', 'numeric', 'min:1'],
            'address' => ['nullable', 'string'],
            'paid_leave_total' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'paid_leave_balance' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        if (! isset($validated['paid_leave_total']) || $validated['paid_leave_total'] === null) {
            $validated['paid_leave_total'] = 18.0;
        }
        if (! isset($validated['paid_leave_balance']) || $validated['paid_leave_balance'] === null) {
            $validated['paid_leave_balance'] = $validated['paid_leave_total'];
        }

        if (! empty($validated['employee_code'])) {
            $validated['employee_code'] = trim($validated['employee_code']);
            Employee::onlyTrashed()->where('employee_code', $validated['employee_code'])->forceDelete();
        } else {
            $validated['employee_code'] = Employee::generateCode();
        }

        if (! empty($validated['email'])) {
            Employee::onlyTrashed()->where('email', $validated['email'])->forceDelete();
        }

        $employee = Employee::create($validated);

        AuditLogger::log('create', 'employees', $employee->id, null, $employee->toArray());

        return $this->successResponse(
            $employee->fresh(['branch', 'user']),
            'Employee added successfully',
            201
        );
    }

    public function show(Request $request, Employee $employee): JsonResponse
    {
        $user = $request->user();
        if ($user && ! $user->canSeeAllBranches() && (int) $employee->branch_id !== (int) $user->branchId()) {
            return $this->errorResponse('Unauthorized access to employee in another branch.', 403);
        }

        $employee->load(['branch', 'user', 'attendances' => fn ($q) => $q->latest('date')->take(30)]);

        return $this->successResponse($this->appendPortalFields($employee), 'Employee retrieved successfully');
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $user = $request->user();
        if ($user && ! $user->canSeeAllBranches() && (int) $employee->branch_id !== (int) $user->branchId()) {
            return $this->errorResponse('Unauthorized action.', 403);
        }

        $validated = $request->validate([
            'employee_code' => ['sometimes', 'nullable', 'string', 'max:50', 'unique:employees,employee_code,' . $employee->id],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['sometimes', 'required', 'date'],
            'employee_type' => ['nullable', 'string', 'max:50'],
            'salary' => ['sometimes', 'required', 'numeric', 'min:1'],
            'address' => ['nullable', 'string'],
            'paid_leave_total' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'paid_leave_balance' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'status' => ['sometimes', 'required', 'string', 'in:active,inactive'],
        ]);

        $old = $employee->toArray();
        $employee->update($validated);

        AuditLogger::log('update', 'employees', $employee->id, $old, $employee->fresh()->toArray());

        return $this->successResponse($this->appendPortalFields($employee->fresh(['branch', 'user'])), 'Employee updated');
    }

    /**
     * Reset an employee's portal password so they must create a new one on next login.
     */
    public function resetPortalPassword(Request $request, Employee $employee): JsonResponse
    {
        $user = $request->user();
        if ($user && ! $user->canSeeAllBranches() && (int) $employee->branch_id !== (int) $user->branchId()) {
            return $this->errorResponse('Unauthorized action.', 403);
        }

        $employee->resetPortalPassword();
        AuditLogger::log('reset_portal_password', 'employees', $employee->id, null, [
            'by_user_id' => $user?->id,
            'employee_name' => $employee->name,
            'branch_id' => $employee->branch_id,
            'channel' => 'api',
        ]);

        return $this->successResponse(null, "Portal password cleared for {$employee->name}. They can create a new password on their next login.");
    }

    private function appendPortalFields(Employee $employee): array
    {
        return array_merge($employee->toArray(), [
            'has_portal_password' => $employee->hasPortalPassword(),
            'portal_password' => $employee->portal_password_plain,
        ]);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $id = $employee->id;
        if ($employee->user) {
            $employee->user->forceDelete();
        }
        if ($employee->email) {
            User::withTrashed()->where('email', $employee->email)->forceDelete();
        }
        User::withTrashed()->where('username', $employee->employee_code)->forceDelete();

        $employee->forceDelete();

        AuditLogger::log('delete', 'employees', $id);

        return $this->successResponse(null, 'Employee deleted');
    }
}
