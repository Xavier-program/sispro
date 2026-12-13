<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function terminal(Request $request, string $token)
    {
        $company = Company::where('terminal_token', $token)
            ->where('active', true)
            ->firstOrFail();

        if ($request->boolean('reset')) {
            $request->session()->forget("terminal.{$token}.employee_id");
        }

        $employeeId = $request->session()->get("terminal.{$token}.employee_id");

        $employee = $employeeId
            ? Employee::where('company_id', $company->id)
                ->where('active', true)
                ->find($employeeId)
            : null;

        $employees = Employee::where('company_id', $company->id)
            ->where('active', true)
            ->orderBy('last_name')
            ->orderBy('name')
            ->get();

        $latestRecords = AttendanceRecord::where('company_id', $company->id)
            ->whereDate('recorded_at', today())
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->unique('employee_id');

        $employeeStates = $latestRecords
            ->mapWithKeys(fn ($record) => [
                $record->employee_id => $this->stateFor($record->type),
            ])
            ->all();

        if (!$employee) {
            return view('attendance.terminal', compact(
                'company',
                'token',
                'employees',
                'employeeStates'
            ));
        }

        $last = AttendanceRecord::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->whereDate('recorded_at', today())
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $state = $this->stateFor($last?->type);

        return view('attendance.terminal', compact(
            'company',
            'token',
            'employee',
            'employees',
            'employeeStates',
            'state',
            'last'
        ));
    }

    public function record(Request $request, string $token)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:entry,break_start,break_end,exit'],
        ]);

        $company = Company::where('terminal_token', $token)
            ->where('active', true)
            ->firstOrFail();

        $employeeId = $request->session()->get("terminal.{$token}.employee_id");

        $employee = Employee::where('company_id', $company->id)
            ->where('active', true)
            ->find($employeeId);

        if (!$employee) {
            throw ValidationException::withMessages([
                'pin' => 'Consulta tu estado con tu PIN antes de registrar un movimiento.',
            ]);
        }

        $record = DB::transaction(function () use ($company, $employee, $validated) {

            $lockedEmployee = Employee::where('id', $employee->id)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            $last = AttendanceRecord::where('company_id', $company->id)
                ->where('employee_id', $lockedEmployee->id)
                ->whereDate('recorded_at', today())
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            $type = $validated['type'];

            $allowed = match ($last?->type) {
                null => $type === 'entry',
                'entry', 'break_end' => in_array($type, ['break_start', 'exit']),
                'break_start' => $type === 'break_end',
                'exit' => false,
                default => false,
            };

            if (!$allowed) {
                throw ValidationException::withMessages([
                    'pin' => 'Movimiento incorrecto. Revisa el estado de tu jornada.',
                ]);
            }

            return AttendanceRecord::create([
                'company_id' => $company->id,
                'employee_id' => $lockedEmployee->id,
                'type' => $type,
                'recorded_at' => now(),
            ]);
        });

        $request->session()->forget("terminal.{$token}.employee_id");

        return redirect()
            ->route('attendance.terminal', ['token' => $token])
            ->with('success', $this->message($record->type))
            ->with('employee_name', $employee->name . ' ' . $employee->last_name)
            ->with('recorded_time', $record->recorded_at->format('d/m/Y H:i:s'));
    }

    public function status(Request $request, string $token)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer'],
            'pin' => ['required', 'digits:4'],
        ]);

        $company = Company::where('terminal_token', $token)
            ->where('active', true)
            ->firstOrFail();

        $employee = Employee::where('company_id', $company->id)
            ->where('active', true)
            ->find($validated['employee_id']);

        if ($employee && !Hash::check($validated['pin'], $employee->pin_hash)) {
            $employee = null;
        }

        if (!$employee) {
            throw ValidationException::withMessages([
                'pin' => 'PIN incorrecto o colaborador inactivo.',
            ]);
        }

        $request->session()->put("terminal.{$token}.employee_id", $employee->id);

        $last = AttendanceRecord::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->whereDate('recorded_at', today())
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $state = $this->stateFor($last?->type);

        $employees = Employee::where('company_id', $company->id)
            ->where('active', true)
            ->orderBy('last_name')
            ->orderBy('name')
            ->get();

        $latestRecords = AttendanceRecord::where('company_id', $company->id)
            ->whereDate('recorded_at', today())
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->unique('employee_id');

        $employeeStates = $latestRecords
            ->mapWithKeys(fn ($record) => [
                $record->employee_id => $this->stateFor($record->type),
            ])
            ->all();

        return view('attendance.terminal', [
            'company' => $company,
            'token' => $token,
            'employee' => $employee,
            'employees' => $employees,
            'employeeStates' => $employeeStates,
            'state' => $state,
            'last' => $last,
        ]);
    }

    private function stateFor(?string $type): string
    {
        return match ($type) {
            null => 'not_started',
            'entry', 'break_end' => 'working',
            'break_start' => 'on_break',
            'exit' => 'finished',
            default => 'not_started',
        };
    }

    private function message(string $type): string
    {
        return match ($type) {
            'entry' => 'Entrada registrada correctamente.',
            'break_start' => 'Inicio de descanso registrado.',
            'break_end' => 'Regreso del descanso registrado.',
            'exit' => 'Salida registrada correctamente.',
        };
    }
}
