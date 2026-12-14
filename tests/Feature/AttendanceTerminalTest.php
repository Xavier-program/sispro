<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceTerminalTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_registration_generates_terminal_token(): void
    {
        $response = $this->post(route('company.register.store'), [
            'company_name' => 'Empresa de prueba',
            'owner_name' => 'Administrador',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $company = Company::where('name', 'Empresa de prueba')->firstOrFail();

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotEmpty($company->terminal_token);
    }

    public function test_employee_can_consult_and_register_entry_without_hidden_pin(): void
    {
        $company = Company::create([
            'name' => 'Empresa terminal',
            'active' => true,
            'terminal_token' => 'terminal-test-token',
        ]);

        $employee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-001',
            'name' => 'Ana',
            'last_name' => 'Lopez',
            'pin_hash' => Hash::make('1234'),
            'active' => true,
        ]);

        $terminal = $this->get(route('attendance.terminal', [
            'token' => $company->terminal_token,
        ]));

        $terminal->assertOk();
        $terminal->assertSee('Empresa terminal');
        $terminal->assertSee('Ana Lopez');
        $terminal->assertDontSee('EMP-001');
        $terminal->assertDontSee('CONSULTAR MI ESTADO');

        $status = $this->post(route('attendance.status', ['token' => $company->terminal_token]), [
            'employee_id' => $employee->id,
            'pin' => '1234',
        ]);

        $status->assertOk();
        $status->assertSee('Ana Lopez');

        $entry = $this->post(route('attendance.record', ['token' => $company->terminal_token]), [
            'type' => 'entry',
        ]);

        $entry->assertRedirect(route('attendance.terminal', [
            'token' => $company->terminal_token,
        ]));

        $this->assertDatabaseHas('attendance_records', [
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'entry',
        ]);

        $terminal = $this->get(route('attendance.terminal', [
            'token' => $company->terminal_token,
        ]));

        $terminal->assertOk();
        $terminal->assertSee('Ana Lopez');
        $terminal->assertSee('Trabajando');
        $terminal->assertSee('employee-state working');
    }

    public function test_pin_must_match_the_selected_employee(): void
    {
        $company = Company::create([
            'name' => 'Empresa terminal',
            'active' => true,
            'terminal_token' => 'terminal-test-token-two',
        ]);

        $firstEmployee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-001',
            'name' => 'Ana',
            'last_name' => 'Lopez',
            'pin_hash' => Hash::make('1234'),
            'active' => true,
        ]);

        $secondEmployee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-002',
            'name' => 'Luis',
            'last_name' => 'Perez',
            'pin_hash' => Hash::make('5678'),
            'active' => true,
        ]);

        $response = $this->post(route('attendance.status', ['token' => $company->terminal_token]), [
            'employee_id' => $secondEmployee->id,
            'pin' => '1234',
        ]);

        $response->assertSessionHasErrors('pin');
        $this->assertNotEquals($firstEmployee->id, $secondEmployee->id);
    }
}
