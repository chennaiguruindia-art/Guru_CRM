<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'requirement_date',
        'title',
        'details',
        'cost',
        'status',
        'paid_amount',
        'payment_image',
        'payment_image_uploaded_at',
        'payment_remarks',
        'paid_at',
        'created_by',
        'approved_by',
    ];

    protected $casts = [
        'requirement_date' => 'date',
        'paid_at' => 'datetime',
        'payment_image_uploaded_at' => 'datetime',
        'cost' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
