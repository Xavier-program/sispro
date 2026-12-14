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

    public function employeeCountForBilling(): int
    {
        return $this->employees()->where('active', true)->count();
    }

    public static function billingFeeForEmployeeCount(int $count): float
    {
        return match (true) {
            $count <= 10 => 299,
            $count <= 20 => 399,
            $count <= 30 => 599,
            $count <= 50 => 799,
            $count <= 75 => 999,
            $count <= 100 => 1299,
            $count <= 150 => 1699,
            $count <= 200 => 1999,
            $count <= 300 => 2699,
            default => 3499,
        };
    }

    public function syncBillingFee(): void
    {
        $this->monthly_fee = static::billingFeeForEmployeeCount(
            $this->employeeCountForBilling()
        );
        $this->save();
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
