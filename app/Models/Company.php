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
        'legal_terms_accepted_at',
        'legal_terms_version',
        'privacy_notice_accepted_at',
        'privacy_notice_version',
        'legal_accepted_by_ip',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'next_payment_date' => 'date',
            'last_payment_date' => 'date',
            'monthly_fee' => 'decimal:2',
            'legal_terms_accepted_at' => 'datetime',
            'privacy_notice_accepted_at' => 'datetime',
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

    public function billingOverdueMonths(): int
    {
        if (!$this->next_payment_date) {
            return 0;
        }

        $due = $this->next_payment_date->copy()->startOfDay();
        $today = today()->startOfDay();

        if (!$due->lt($today)) {
            return 0;
        }

        $months = 0;

        while ($due->lt($today)) {
            $months++;
            $due = $due->addMonthNoOverflow();
        }

        return $months;
    }

    public function billingDebtSummary(): array
    {
        $this->syncBillingFee();

        $overdueMonths = $this->billingOverdueMonths();
        $baseDebt = round((float) $this->monthly_fee * $overdueMonths, 2);
        $administrativeFee = round($baseDebt * 0.30, 2);

        return [
            'overdue_months' => $overdueMonths,
            'base_debt' => $baseDebt,
            'administrative_fee' => $administrativeFee,
            'total_debt' => round($baseDebt + $administrativeFee, 2),
        ];
    }

    public function hasBillingDebt(): bool
    {
        return $this->billingDebtSummary()['total_debt'] > 0;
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
