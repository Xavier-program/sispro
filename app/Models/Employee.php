<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $fillable = [
        'company_id',
        'employee_number',
        'name',
        'last_name',
        'email',
        'phone',
        'pin_hash',
        'pin_encrypted',
        'hire_date',
        'position',
        'department',
        'work_schedule',
        'active',
    ];

    protected $hidden = [
        'pin_hash',
        'pin_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'active' => 'boolean',
            'work_schedule' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
