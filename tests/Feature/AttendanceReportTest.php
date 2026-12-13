<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_preview_daily_report_for_selected_employee(): void
    {
        [$company, $owner] = $this->createCompanyAndOwner();

        $employee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-001',
            'name' => 'Ana',
            'last_name' => 'Lopez',
            'department' => 'Ventas',
            'pin_hash' => Hash::make('1234'),
            'active' => true,
        ]);

        AttendanceRecord::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'entry',
            'recorded_at' => today()->setTime(8, 0),
        ]);

        AttendanceRecord::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'break_start',
            'recorded_at' => today()->setTime(10, 0),
        ]);

        AttendanceRecord::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'break_end',
            'recorded_at' => today()->setTime(10, 30),
        ]);

        AttendanceRecord::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'exit',
            'recorded_at' => today()->setTime(17, 0),
        ]);

        $response = $this->actingAs($owner)->get(route('attendance.reports', [
            'period' => 'daily',
            'employee_ids' => [$employee->id],
        ]));

        $response->assertOk();
        $response->assertSee('Reportes de asistencia');
        $response->assertSee('Ana Lopez');
        $response->assertSee('Ventas');
        $response->assertSee('08:30');
    }

    public function test_owner_can_download_daily_report_as_excel(): void
    {
        [$company, $owner] = $this->createCompanyAndOwner();

        $employee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-002',
            'name' => 'Luis',
            'last_name' => 'Perez',
            'department' => 'Operaciones',
            'pin_hash' => Hash::make('5678'),
            'active' => true,
        ]);

        AttendanceRecord::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'entry',
            'recorded_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('attendance.reports.export.excel', [
            'period' => 'daily',
            'employee_ids' => [$employee->id],
        ]));

        $response->assertOk();
        $response->assertDownload();
        $disposition = $response->headers->get('content-disposition');
        $this->assertStringContainsString('reporte-asistencia-', $disposition);
        $this->assertStringContainsString('.xlsx', $disposition);
        $this->assertStringStartsWith('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('content-type'));
    }

    public function test_owner_can_download_daily_report_as_pdf(): void
    {
        [$company, $owner] = $this->createCompanyAndOwner();

        $employee = Employee::create([
            'company_id' => $company->id,
            'employee_number' => 'EMP-003',
            'name' => 'Marta',
            'last_name' => 'Rojas',
            'department' => 'Administracion',
            'pin_hash' => Hash::make('9012'),
            'active' => true,
        ]);

        AttendanceRecord::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'type' => 'entry',
            'recorded_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('attendance.reports.export.pdf', [
            'period' => 'daily',
            'employee_ids' => [$employee->id],
        ]));

        $response->assertOk();
        $disposition = $response->headers->get('content-disposition');
        $this->assertStringContainsString('reporte-asistencia-', $disposition);
        $this->assertStringContainsString('.pdf', $disposition);
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    private function createCompanyAndOwner(): array
    {
        $company = Company::create([
            'name' => 'Empresa reportes',
            'active' => true,
            'terminal_token' => 'report-test-token',
        ]);

        $owner = User::create([
            'name' => 'Administrador',
            'email' => 'report-owner@example.com',
            'password' => 'password123',
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        return [$company, $owner];
    }
}
