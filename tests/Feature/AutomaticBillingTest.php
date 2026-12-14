<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutomaticBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_fee_uses_employee_count_ranges(): void
    {
        $this->assertSame(299.0, Company::billingFeeForEmployeeCount(0));
        $this->assertSame(299.0, Company::billingFeeForEmployeeCount(10));
        $this->assertSame(399.0, Company::billingFeeForEmployeeCount(11));
        $this->assertSame(399.0, Company::billingFeeForEmployeeCount(20));
        $this->assertSame(599.0, Company::billingFeeForEmployeeCount(21));
        $this->assertSame(799.0, Company::billingFeeForEmployeeCount(31));
        $this->assertSame(999.0, Company::billingFeeForEmployeeCount(51));
        $this->assertSame(1299.0, Company::billingFeeForEmployeeCount(76));
        $this->assertSame(1699.0, Company::billingFeeForEmployeeCount(101));
        $this->assertSame(1999.0, Company::billingFeeForEmployeeCount(151));
        $this->assertSame(2699.0, Company::billingFeeForEmployeeCount(201));
        $this->assertSame(3499.0, Company::billingFeeForEmployeeCount(301));
        $this->assertSame(3499.0, Company::billingFeeForEmployeeCount(500));
    }

    public function test_active_employee_changes_update_company_fee(): void
    {
        $company = Company::create([
            'name' => 'Empresa tarifa',
            'active' => true,
            'terminal_token' => 'automatic-billing-token',
        ]);

        $employee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-AUTO-1',
            'name' => 'Ana',
            'last_name' => 'Lopez',
            'pin_hash' => Hash::make('1234'),
            'active' => true,
        ]);

        $company->syncBillingFee();
        $this->assertSame('299.00', $company->monthly_fee);

        $employee->update(['active' => false]);
        $company->syncBillingFee();
        $this->assertSame('299.00', $company->monthly_fee);
    }
}
