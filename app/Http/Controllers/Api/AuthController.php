<?php

namespace App\Http\Controllers\Api;

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
    /**
     * Mobile login: accepts phone, email, or username + password.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'login' => ['required_without:phone', 'string'],
            'phone' => ['required_without:login', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $rawIdentifier = $request->input('phone') ?? $request->input('login');
        $normalizedPhone = Phone::normalize($rawIdentifier);

        // Find user by normalized phone, or fallback to email / username
        $user = null;
        if ($normalizedPhone) {
            $user = User::where('phone', $normalizedPhone)->first();
        }

        if (! $user) {
            $user = User::where('email', $rawIdentifier)
                ->orWhere('username', $rawIdentifier)
                ->first();
        }

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('Invalid login credentials provided.', 401, [
                'login' => ['The provided credentials do not match our records.'],
            ]);
        }

        if ($user->status !== 'active') {
            return $this->errorResponse('This account has been deactivated. Please contact your administrator.', 403);
        }

        $deviceName = $request->input('device_name', $request->header('User-Agent', 'MobileApp'));
        $token = $user->createToken($deviceName)->plainTextToken;
        $this->syncFcmToken($user, $request, $deviceName);

        // Log audit event
        AuditLogger::log('api_login', 'authentication', $user->id, null, [
            'ip' => $request->ip(),
            'user' => $user->name,
            'device' => $deviceName,
        ]);

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUserData($user),
        ], 'Login successful');
    }

    /**
     * Mobile Employee Punch Login: accepts employee `name` (or `employee_name`),
     * optional `branch_id` (when duplicate names exist), and `password`
     * (first-time setup with `password_confirmation` if no password exists yet).
     * Employee ID (`employee_code`) login has been removed.
     */
    public function employeeLogin(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required_without:employee_name', 'nullable', 'string', 'max:255'],
            'employee_name' => ['required_without:name', 'nullable', 'string', 'max:255'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'password' => ['nullable', 'string'],
            'password_confirmation' => ['nullable', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $rawName = trim((string) ($request->input('name') ?? $request->input('employee_name')));
        $normalizedName = mb_strtolower(preg_replace('/\s+/', ' ', $rawName));

        $query = \App\Models\Employee::with('branch')
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName]);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        $matches = $query->get();

        if ($matches->isEmpty()) {
            return $this->errorResponse('No employee found with name "' . $rawName . '". Please check with your branch admin.', 422, [
                'name' => ['No employee found with this name.'],
            ]);
        }

        $activeMatches = $matches->where('status', 'active')->values();
        if ($activeMatches->isEmpty()) {
            return $this->errorResponse('This employee account is currently inactive.', 403);
        }

        if ($activeMatches->count() > 1) {
            $branches = $activeMatches->pluck('branch')->filter()->unique('id')->values()->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'code' => $b->code,
                'display_name' => $b->display_name,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Multiple employees share this name. Please select your branch.',
                'data' => [
                    'requires_branch_selection' => true,
                    'branches' => $branches,
                ],
            ], 409);
        }

        /** @var \App\Models\Employee $employee */
        $employee = $activeMatches->first();
        $hasPassword = $employee->hasPortalPassword();

        // First-time password setup
        if (! $hasPassword) {
            if (! $request->filled('password')) {
                return $this->successResponse([
                    'requires_password_setup' => true,
                    'requires_password' => false,
                    'employee_name' => $employee->name,
                    'branch' => $employee->branch ? [
                        'id' => $employee->branch->id,
                        'name' => $employee->branch->name,
                        'display_name' => $employee->branch->display_name,
                    ] : null,
                ], 'First-time login: please create your password.');
            }

            $request->validate([
                'password' => ['required', 'string', 'min:4', 'max:100', 'confirmed'],
            ]);

            $user = $employee->setPortalPassword($request->input('password'));

            AuditLogger::log('employee_first_password_set', 'employee_portal', $user->id, null, [
                'ip' => $request->ip(),
                'employee_id' => $employee->id,
                'name' => $employee->name,
                'branch_id' => $employee->branch_id,
                'channel' => 'api',
            ]);
        } else {
            // Returning employee password verification
            if (! $request->filled('password')) {
                return $this->successResponse([
                    'requires_password_setup' => false,
                    'requires_password' => true,
                    'employee_name' => $employee->name,
                    'branch' => $employee->branch ? [
                        'id' => $employee->branch->id,
                        'name' => $employee->branch->name,
                        'display_name' => $employee->branch->display_name,
                    ] : null,
                ], 'Please enter your password.');
            }

            $user = $employee->ensurePortalUser();
            if (! Hash::check($request->input('password'), $user->password)) {
                return $this->errorResponse('Incorrect password. Please try again or ask your branch admin to reset it.', 401, [
                    'password' => ['Incorrect password.'],
                ]);
            }
        }

        $deviceName = $request->input('device_name', $request->header('User-Agent', 'MobileApp Employee Punch'));
        $token = $user->createToken($deviceName)->plainTextToken;
        $this->syncFcmToken($user, $request, $deviceName);

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $address = $request->input('address');

        // Look up today's existing attendance (do NOT auto punch-in; employee will click Punch In explicitly)
        $today = now('Asia/Kolkata')->toDateString();
        $todayAttendance = \App\Models\Attendance::where('employee_id', $employee->id)
            ->where('date', $today)
            ->first();

        AuditLogger::log('api_employee_login', 'authentication', $user->id, null, [
            'ip' => $request->ip(),
            'employee_id' => $employee->id,
            'name' => $employee->name,
            'device' => $deviceName,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'address' => $address,
        ]);

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUserData($user),
            'employee' => $employee->load('branch'),
            'today_attendance' => $todayAttendance,
        ], 'Employee authenticated successfully');
    }

    /**
     * Return authenticated user profile and permissions.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->successResponse($this->formatUserData($user), 'User profile loaded');
    }

    /**
     * Revoke current token.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $tokenId = $user->currentAccessToken()?->id;
        \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\EnsureHrmUnlocked::apiUnlockCacheKey($user->id, $tokenId));

        // Revoke the current access token
        $user->currentAccessToken()?->delete();

        if ($fcmToken = $request->input('fcm_token')) {
            DeviceToken::where('user_id', $user->id)
                ->where('token', $fcmToken)
                ->delete();
        }

        AuditLogger::log('api_logout', 'authentication', $user->id, null, [
            'ip' => $request->ip(),
            'user' => $user->name,
        ]);

        return $this->successResponse(null, 'Logged out successfully');
    }

    /**
     * Update current user profile.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone,' . $user->id],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $normalizedPhone = Phone::normalize($validated['phone']);
        if ($normalizedPhone) {
            $validated['phone'] = $normalizedPhone;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($validated);

        return $this->successResponse($this->formatUserData($user->fresh()), 'Profile updated successfully');
    }

    /**
     * Update password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse('Current password does not match.', 422, [
                'current_password' => ['The provided current password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        AuditLogger::log('password_change', 'authentication', $user->id);

        return $this->successResponse(null, 'Password updated successfully');
    }

    /**
     * Build rich representation of user for mobile client.
     */
    private function formatUserData(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'employee.branch']);

        $isSuperAdmin = $user->hasRole('super-admin');

        $permissions = [];
        if ($isSuperAdmin) {
            $modules = config('permissions.modules', []);
            foreach ($modules as $module => $actions) {
                foreach ($actions as $action) {
                    $permissions[] = "{$module}.{$action}";
                }
            }
        } else {
            $permissions = $user->roles
                ->flatMap(fn ($role) => $role->permissions)
                ->pluck('slug')
                ->unique()
                ->values()
                ->all();
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar ? asset('storage/' . $user->avatar) : null,
            'status' => $user->status,
            'roles' => $user->roles->pluck('slug')->all(),
            'is_super_admin' => $isSuperAdmin,
            'can_access_crm' => $user->hasAnyRole(['super-admin', 'admin']),
            'branch' => [
                'id' => $user->branchId(),
                'label' => $user->branchLabel(),
                'name' => $user->employee?->branch?->name,
                'code' => $user->employee?->branch?->code,
            ],
            'employee' => $user->employee ? [
                'id' => $user->employee->id,
                'employee_code' => $user->employee->employee_code,
                'designation' => $user->employee->designation,
                'department' => $user->employee->department,
            ] : null,
            'permissions' => $permissions,
        ];
    }

    /**
     * Save or refresh an optional FCM device token supplied during mobile login.
     */
    private function syncFcmToken(User $user, Request $request, string $deviceName): void
    {
        $fcmToken = $request->input('fcm_token');
        if (! is_string($fcmToken) || trim($fcmToken) === '') {
            return;
        }

        $platform = $request->input('platform', 'android');
        if (! in_array($platform, ['android', 'ios', 'web'], true)) {
            $platform = 'android';
        }

        DeviceToken::updateOrCreate(
            ['token' => trim($fcmToken)],
            [
                'user_id' => $user->id,
                'platform' => $platform,
                'device_name' => $deviceName,
                'last_used_at' => now(),
            ]
        );
    }
}
