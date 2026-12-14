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
                'next_payment_date' => '2027-01-15',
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

    public function test_superadmin_can_edit_company_and_owner_credentials(): void
    {
        $superadmin = User::create([
            'name' => 'Superadministrador',
            'email' => 'edit-superadmin@example.com',
            'password' => 'password123',
            'company_id' => null,
            'role' => 'superadmin',
        ]);

        $company = Company::create([
            'name' => 'Empresa anterior',
            'active' => true,
            'terminal_token' => 'edit-company-token',
        ]);

        $owner = User::create([
            'name' => 'Propietario anterior',
            'email' => 'old-owner@example.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        $this->actingAs($superadmin)->put(
            route('superadmin.companies.update', $company),
            [
                'company_name' => 'Empresa nueva',
                'legal_name' => 'Empresa Nueva SA',
                'rfc' => 'ENSA860101ABC',
                'phone' => '9991234567',
                'company_email' => 'nuevo-correo@empresa.com',
                'address' => 'Nueva dirección',
                'next_payment_date' => '2027-01-15',
                'owner_name' => 'Propietario nuevo',
                'email' => 'new-owner@example.com',
                'password' => 'nueva-password',
                'password_confirmation' => 'nueva-password',
                'active' => '1',
            ]
        )->assertRedirect(route('superadmin.companies.index'));

        $company->refresh();
        $owner->refresh();

        $this->assertSame('Empresa nueva', $company->name);
        $this->assertSame('Empresa Nueva SA', $company->legal_name);
        $this->assertSame('2027-01-15', $company->next_payment_date->format('Y-m-d'));
        $this->assertSame('Propietario nuevo', $owner->name);
        $this->assertSame('new-owner@example.com', $owner->email);
    }

    public function test_overdue_company_billing_blocks_report_access(): void
    {
        $company = Company::create([
            'name' => 'Empresa atrasada',
            'active' => true,
            'terminal_token' => 'overdue-company-token',
            'monthly_fee' => 299,
            'next_payment_date' => today()->subMonth()->format('Y-m-d'),
        ]);

        $owner = User::create([
            'name' => 'Propietario atrasado',
            'email' => 'overdue-owner@example.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        $response = $this->actingAs($owner)->get(route('attendance.reports'));

        $response->assertOk();
        $response->assertSee('Reportes suspendidos por adeudo');
        $response->assertSee('30% administrativo');

        $this->actingAs($owner)
            ->get(route('attendance.reports.export.excel'))
            ->assertRedirect(route('attendance.reports'));
    }

    public function test_company_registration_requires_legal_acceptance(): void
    {
        $response = $this->post(route('company.register.store'), [
            'company_name' => 'Empresa legal',
            'owner_name' => 'Propietario legal',
            'email' => 'legal-owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors(['accept_terms', 'accept_privacy']);
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_company_registration_stores_legal_acceptance(): void
    {
        $response = $this->post(route('company.register.store'), [
            'company_name' => 'Empresa legal aceptada',
            'owner_name' => 'Propietario legal aceptado',
            'email' => 'accepted-owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'accept_terms' => '1',
            'accept_privacy' => '1',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $company = Company::where('name', 'Empresa legal aceptada')->firstOrFail();

        $this->assertNotNull($company->legal_terms_accepted_at);
        $this->assertSame('1.0', $company->legal_terms_version);
        $this->assertNotNull($company->privacy_notice_accepted_at);
        $this->assertSame('1.0', $company->privacy_notice_version);
    }

    public function test_legal_pages_are_public(): void
    {
        $this->get(route('legal.terms'))->assertOk()->assertSee('Términos de uso');
        $this->get(route('legal.privacy'))->assertOk()->assertSee('Aviso de privacidad');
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
