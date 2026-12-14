<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_manage_companies_but_owner_cannot(): void
    {
        $superadmin = User::create([
            'name' => 'Superadministrador',
            'email' => 'superadmin@example.com',
            'password' => 'password123',
            'company_id' => null,
            'role' => 'superadmin',
        ]);

        $company = Company::create([
            'name' => 'Empresa propietaria',
            'active' => true,
            'terminal_token' => 'owner-company-token',
        ]);

        $owner = User::create([
            'name' => 'Propietario',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.companies.index'))
            ->assertOk()
            ->assertSee('Empresa propietaria');

        $this->actingAs($owner)
            ->get(route('superadmin.companies.index'))
            ->assertForbidden();
    }

    public function test_inactive_company_blocks_owner_dashboard(): void
    {
        $company = Company::create([
            'name' => 'Empresa suspendida',
            'active' => false,
            'terminal_token' => 'inactive-company-token',
        ]);

        $owner = User::create([
            'name' => 'Propietario suspendido',
            'email' => 'inactive-owner@example.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_superadmin_can_update_billing_and_register_monthly_payment(): void
    {
        $superadmin = User::create([
            'name' => 'Superadministrador',
            'email' => 'billing-superadmin@example.com',
            'password' => 'password123',
            'company_id' => null,
            'role' => 'superadmin',
        ]);

        $company = Company::create([
            'name' => 'Empresa con cobro',
            'active' => true,
            'terminal_token' => 'billing-company-token',
            'monthly_fee' => 500,
            'next_payment_date' => '2026-01-15',
        ]);

        $this->actingAs($superadmin)->patch(
            route('superadmin.companies.billing', $company),
            [
                'next_payment_date' => '2026-01-15',
                'monthly_fee' => 500,
            ]
        )->assertRedirect(route('superadmin.companies.index'));

        $this->actingAs($superadmin)->post(
            route('superadmin.companies.payments.store', $company),
            [
                'paid_for_month' => '2026-01-01',
                'payment_date' => '2026-01-10',
                'amount' => 500,
                'notes' => 'Primer pago mensual',
            ]
        )->assertRedirect(route('superadmin.companies.index'));

        $company->refresh();

        $this->assertSame('2026-02-15', $company->next_payment_date->format('Y-m-d'));
        $this->assertSame('2026-01-10', $company->last_payment_date->format('Y-m-d'));
        $payment = $company->payments()->firstOrFail();
        $this->assertSame('2026-01-01', $payment->paid_for_month->format('Y-m-d'));
        $this->assertSame('2026-01-10', $payment->payment_date->format('Y-m-d'));
        $this->assertSame('500.00', $payment->amount);
    }

    public function test_login_redirects_superadmin_to_company_panel(): void
    {
        $superadmin = User::create([
            'name' => 'Superadministrador',
            'email' => 'login-superadmin@example.com',
            'password' => 'password123',
            'company_id' => null,
            'role' => 'superadmin',
        ]);

        $this->post(route('login'), [
            'email' => $superadmin->email,
            'password' => 'password123',
        ])
            ->assertRedirect(route('superadmin.companies.index'));
    }
}
