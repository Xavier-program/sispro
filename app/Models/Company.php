<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'name',
        'legal_name',
        'rfc',
        'phone',
        'email',
        'address',
        'active',
        'terminal_token',
        'next_payment_date',
        'last_payment_date',
        'monthly_fee',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'next_payment_date' => 'date',
            'last_payment_date' => 'date',
            'monthly_fee' => 'decimal:2',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CompanyPayment::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
