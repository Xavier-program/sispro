<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class EmployeeScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_schedule_pin_and_reactivation_work_without_pin_change(): void
    {
        $company = Company::create([
            'name' => 'Empresa horarios',
            'active' => true,
            'terminal_token' => 'schedule-terminal-token',
        ]);

        $owner = User::create([
            'name' => 'Administrador',
            'email' => 'schedule-owner@example.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        $response = $this->actingAs($owner)->post(route('employees.store'), [
            'employee_number' => 'EMP-HORARIO-1',
            'name' => 'Carlos',
            'last_name' => 'Diaz',
            'department' => 'Almacen',
            'work_schedules' => [
                [
                    'name' => 'Horario habitual',
                    'start' => '08:00',
                    'end' => '17:00',
                    'days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                ],
                [
                    'name' => 'Horario de sábado',
                    'start' => '09:00',
                    'end' => '14:00',
                    'days' => ['saturday'],
                ],
            ],
            'rest_days' => ['sunday'],
        ]);

        $employee = Employee::where('company_id', $company->id)->firstOrFail();

        $response->assertRedirect(route('employees.index'));
        $this->assertNotEmpty($employee->pin_encrypted);
        $this->assertMatchesRegularExpression('/^\d{4}$/', Crypt::decryptString($employee->pin_encrypted));
        $this->assertContains('sunday', $employee->work_schedule['rest_days']);
        $this->assertSame('08:00', $employee->work_schedule['schedules'][0]['start']);
        $this->assertSame('09:00', $employee->work_schedule['schedules'][1]['start']);
        $this->assertContains('saturday', $employee->work_schedule['schedules'][1]['days']);

        $employee->update(['active' => false]);
        $originalPin = Crypt::decryptString($employee->pin_encrypted);

        $reactivate = $this->actingAs($owner)->patch(route('employees.reactivate', $employee));

        $reactivate->assertRedirect(route('employees.index'));
        $this->assertTrue($employee->fresh()->active);
        $this->assertSame($originalPin, Crypt::decryptString($employee->fresh()->pin_encrypted));
    }
}
