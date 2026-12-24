<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_code', 'user_id', 'portal_password_encrypted', 'portal_password_set_at',
        'branch_id', 'name', 'phone', 'email', 'designation',
        'department', 'joining_date', 'employee_type', 'salary', 'status', 'address',
        'dob', 'blood_group', 'emergency_contact',
        'father_name', 'mother_name', 'father_phone', 'mother_phone',
        'father_occupation', 'mother_occupation', 'parent_address',
        'emergency_contact_relation', 'marital_status', 'spouse_name',
        'bank_name', 'bank_account_number', 'bank_ifsc', 'pan_number', 'uan_number', 'pf_number',
        'has_previous_experience', 'aadhaar_document_path', 'bank_account_document_path',
        'experience_letter_path', 'degree_certificate_path', 'marksheet_path',
        'relieving_letter_path', 'previous_payslip_1_path', 'previous_payslip_2_path',
        'previous_payslip_3_path',
        'basic_salary', 'da', 'bonus', 'leave_encashment', 'hra', 'conveyance_allowance', 'special_allowance', 'other_allowance',
        'custom_pf_deduction', 'custom_esi_deduction', 'custom_pt_deduction',
        'paid_leave_total', 'paid_leave_balance',
    ];

    protected $hidden = [
        'portal_password_encrypted',
    ];

    protected $casts = [
        'has_previous_experience' => 'boolean',
        'joining_date' => 'date',
        'dob' => 'date',
        'portal_password_set_at' => 'datetime',
        'salary' => 'decimal:2',
        'basic_salary' => 'decimal:2',
        'da' => 'decimal:2',
        'bonus' => 'decimal:2',
        'leave_encashment' => 'decimal:2',
        'hra' => 'decimal:2',
        'conveyance_allowance' => 'decimal:2',
        'special_allowance' => 'decimal:2',
        'other_allowance' => 'decimal:2',
        'custom_pf_deduction' => 'decimal:2',
        'custom_esi_deduction' => 'decimal:2',
        'custom_pt_deduction' => 'decimal:2',
        'paid_leave_total' => 'float',
        'paid_leave_balance' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function hasPortalPassword(): bool
    {
        return ! is_null($this->portal_password_set_at) && filled($this->portal_password_encrypted);
    }

    public function getPortalPasswordPlainAttribute(): ?string
    {
        if (empty($this->portal_password_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->portal_password_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Ensure a User record exists and is linked to this employee.
     */
    public function ensurePortalUser(): User
    {
        if ($this->user_id) {
            $existing = User::find($this->user_id);
            if ($existing) {
                return $existing;
            }
        }

        $sanitizedCode = strtolower(preg_replace('/[^a-zA-Z0-9_\.]/', '-', $this->employee_code ?: ('emp-' . $this->id)));
        $email = $this->email ?: ($sanitizedCode . '@horti.local');
        $phone = \App\Support\Phone::normalize($this->phone);
        if (! $phone || User::withTrashed()->where('phone', $phone)->where('email', '!=', $email)->exists()) {
            // Keep phone unique on users table if another user already owns it
            $phone = '9' . str_pad((string) (900000000 + $this->id), 9, '0', STR_PAD_LEFT);
        }

        $user = User::withTrashed()->where('email', $email)->first();
        if ($user) {
            if ($user->trashed()) {
                $user->restore();
            }
            $user->update([
                'name' => $this->name,
                'status' => 'active',
                'branch_id' => $this->branch_id,
            ]);
        } else {
            $user = User::create([
                'name' => $this->name,
                'email' => $email,
                'username' => $this->employee_code,
                'phone' => $phone,
                'password' => Str::random(24),
                'status' => 'active',
                'branch_id' => $this->branch_id,
            ]);
        }

        if ($user->roles()->count() === 0) {
            $user->assignRole('employee');
        }

        $this->update(['user_id' => $user->id]);

        return $user;
    }

    /**
     * Persist the employee's portal password (hashed on users, encrypted on employees for branch view).
     */
    public function setPortalPassword(string $plainPassword): User
    {
        $user = $this->ensurePortalUser();

        $user->update([
            'password' => $plainPassword,
            'status' => 'active',
        ]);

        $this->update([
            'portal_password_encrypted' => Crypt::encryptString($plainPassword),
            'portal_password_set_at' => now(),
        ]);

        return $user;
    }

    /**
     * Clear the employee's portal password so they must create a new one on next login.
     */
    public function resetPortalPassword(): void
    {
        $this->update([
            'portal_password_encrypted' => null,
            'portal_password_set_at' => null,
        ]);

        if ($this->user) {
            $this->user->tokens()->delete();
        }
    }

    public static function generateCode(): string
    {
        // withTrashed(), matching Branch::generateCode(): employee_code is
        // unique and soft-deleted rows keep theirs, so counting only live rows
        // would hand back a code that is already taken.
        $last = static::withTrashed()->latest('id')->first();
        $next = $last ? ($last->id + 1) : 1;

        return 'EMP-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
