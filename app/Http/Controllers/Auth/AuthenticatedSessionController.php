<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * $needsBootstrap tells the view to offer signup — which only exists to
     * create the very first account, and disappears as soon as one does.
     */
    public function create(Request $request): View
    {
        $needsBootstrap = false;
        try {
            $needsBootstrap = ! User::query()->exists();
        } catch (\Throwable) {
            try {
                $needsBootstrap = ! User::withoutGlobalScopes()->exists();
            } catch (\Throwable) {
                $needsBootstrap = false;
            }
        }

        $employeeStep = session('employee_login_step', 'name');
        $pendingEmployee = null;
        $duplicateBranches = collect();

        if ($pendingId = session('pending_employee_id')) {
            $pendingEmployee = Employee::with('branch')->find($pendingId);
            if (! $pendingEmployee || $pendingEmployee->status !== 'active') {
                session()->forget(['employee_login_step', 'pending_employee_id', 'pending_employee_name', 'duplicate_branch_ids']);
                $employeeStep = 'name';
                $pendingEmployee = null;
            }
        }

        if ($employeeStep === 'branch') {
            $branchIds = session('duplicate_branch_ids', []);
            $duplicateBranches = Branch::whereIn('id', $branchIds)->orderBy('name')->get();
            if ($duplicateBranches->isEmpty()) {
                $duplicateBranches = Branch::where('status', 'active')->orderBy('name')->get();
            }
        }

        return view('auth.login', [
            'needsBootstrap' => $needsBootstrap,
            'employeeStep' => $employeeStep,
            'pendingEmployee' => $pendingEmployee,
            'pendingEmployeeName' => session('pending_employee_name'),
            'duplicateBranches' => $duplicateBranches,
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Audit Trail
        AuditLogger::log('login', 'authentication', Auth::id(), null, [
            'ip' => $request->ip(),
            'user' => Auth::user()->name,
        ]);

        $user = Auth::user();
        if ($user && ! $user->hasAnyRole(['super-admin', 'admin'])) {
            return redirect()->intended(route('portal.punch'));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Handle Employee Portal login using Employee Name + Password (or first-time password setup).
     * Employee ID login has been removed.
     */
    public function employeeLogin(Request $request): RedirectResponse
    {
        $step = $request->input('step', session('employee_login_step', 'name'));

        // Save optional GPS coordinates across steps
        if ($request->filled('latitude') && $request->filled('longitude')) {
            session([
                'login_latitude' => $request->input('latitude'),
                'login_longitude' => $request->input('longitude'),
                'login_address' => $request->input('address'),
            ]);
        }

        // STEP 2: Password verification for returning employee
        if ($step === 'password') {
            $request->validate([
                'password' => ['required', 'string'],
            ]);

            $employeeId = session('pending_employee_id');
            $employee = $employeeId ? Employee::with('user')->find($employeeId) : null;

            if (! $employee || $employee->status !== 'active') {
                session()->forget(['employee_login_step', 'pending_employee_id', 'pending_employee_name', 'duplicate_branch_ids']);
                return redirect()->route('login')->withErrors([
                    'employee_name' => 'Please enter your Employee Name again.',
                ]);
            }

            if (! $employee->hasPortalPassword()) {
                session(['employee_login_step' => 'setup']);
                return redirect()->route('login');
            }

            $throttleKey = 'employee-login-pw|' . $employee->id . '|' . $request->ip();
            if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                return back()->withErrors([
                    'employee_password' => "Too many attempts. Please wait {$seconds} seconds before trying again.",
                ]);
            }

            $user = $employee->ensurePortalUser();
            if (! Hash::check($request->input('password'), $user->password)) {
                RateLimiter::hit($throttleKey, 60);
                return back()->withErrors([
                    'employee_password' => 'Incorrect password. Please try again or ask your branch admin to reset it.',
                ]);
            }

            RateLimiter::clear($throttleKey);
            return $this->completeEmployeeWebLogin($request, $employee, $user);
        }

        // STEP 1: Match by Employee Name (and optional Branch dropdown if duplicate names exist)
        $request->validate([
            'employee_name' => ['required', 'string', 'max:255'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $rawName = trim((string) $request->input('employee_name'));
        $normalizedName = mb_strtolower(preg_replace('/\s+/', ' ', $rawName));
        $throttleKey = 'employee-login|' . $normalizedName . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 15)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'employee_name' => "Too many login attempts. Please wait {$seconds} seconds before trying again.",
            ])->withInput();
        }

        $query = Employee::with('branch')
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName]);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        $matches = $query->get();

        if ($matches->isEmpty()) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withErrors([
                'employee_name' => 'No employee found with name "' . $rawName . '". Please check your name with your branch admin.',
            ])->withInput();
        }

        // Filter active matches
        $activeMatches = $matches->where('status', 'active')->values();
        if ($activeMatches->isEmpty()) {
            return back()->withErrors([
                'employee_name' => 'This employee account is currently inactive.',
            ])->withInput();
        }

        // Duplicate name across branches -> show Branch dropdown
        if ($activeMatches->count() > 1) {
            session([
                'employee_login_step' => 'branch',
                'pending_employee_name' => $rawName,
                'duplicate_branch_ids' => $activeMatches->pluck('branch_id')->filter()->unique()->values()->all(),
            ]);
            return redirect()->route('login')->withErrors([
                'branch_id' => 'Multiple employees share this name. Please select your branch.',
            ])->withInput();
        }

        RateLimiter::clear($throttleKey);
        /** @var Employee $employee */
        $employee = $activeMatches->first();

        session([
            'pending_employee_id' => $employee->id,
            'pending_employee_name' => $employee->name,
            'employee_login_step' => $employee->hasPortalPassword() ? 'password' : 'setup',
        ]);
        session()->forget('duplicate_branch_ids');

        return redirect()->route('login');
    }

    /**
     * Handle first-time password creation for an employee.
     */
    public function setEmployeeFirstPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:4', 'max:100', 'confirmed'],
        ]);

        $employeeId = session('pending_employee_id');
        $employee = $employeeId ? Employee::find($employeeId) : null;

        if (! $employee || $employee->status !== 'active') {
            session()->forget(['employee_login_step', 'pending_employee_id', 'pending_employee_name', 'duplicate_branch_ids']);
            return redirect()->route('login')->withErrors([
                'employee_name' => 'Session expired. Please enter your Employee Name again.',
            ]);
        }

        // Security check: do not allow overwriting an already-set password via this endpoint
        if ($employee->hasPortalPassword()) {
            session(['employee_login_step' => 'password']);
            return redirect()->route('login')->withErrors([
                'employee_password' => 'Password is already set. Please sign in with your password.',
            ]);
        }

        $user = $employee->setPortalPassword($request->input('password'));

        AuditLogger::log('employee_first_password_set', 'employee_portal', $user->id, null, [
            'ip' => $request->ip(),
            'employee_id' => $employee->id,
            'name' => $employee->name,
            'branch_id' => $employee->branch_id,
        ]);

        return $this->completeEmployeeWebLogin($request, $employee, $user);
    }

    /**
     * Clear the current employee login step and return to Name entry.
     */
    public function resetEmployeeLoginStep(): RedirectResponse
    {
        session()->forget(['employee_login_step', 'pending_employee_id', 'pending_employee_name', 'duplicate_branch_ids']);
        return redirect()->route('login');
    }

    private function completeEmployeeWebLogin(Request $request, Employee $employee, User $user): RedirectResponse
    {
        $latitude = $request->input('latitude') ?: session('login_latitude');
        $longitude = $request->input('longitude') ?: session('login_longitude');
        $address = $request->input('address') ?: session('login_address');

        session()->forget(['employee_login_step', 'pending_employee_id', 'pending_employee_name', 'duplicate_branch_ids']);

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($latitude && $longitude) {
            session([
                'login_latitude' => $latitude,
                'login_longitude' => $longitude,
                'login_address' => $address,
            ]);
        }

        AuditLogger::log('login', 'employee_portal', $user->id, null, [
            'ip' => $request->ip(),
            'employee_id' => $employee->id,
            'name' => $employee->name,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'address' => $address,
        ]);

        return redirect()->route('portal.punch');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        $userName = Auth::user()?->name;

        // Audit Trail
        AuditLogger::log('logout', 'authentication', $userId, null, [
            'ip' => $request->ip(),
            'user' => $userName,
            'reason' => $request->filled('timeout') ? 'idle_timeout_30m' : 'manual_logout',
        ]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($request->filled('timeout')) {
            return redirect()->route('login', ['timeout' => 1]);
        }

        return redirect('/');
    }
}
