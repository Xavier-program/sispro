<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private function companyId(): int
    {
        $companyId = Auth::user()->company_id;

        abort_if(!$companyId, 403, 'Tu usuario no tiene una empresa asignada.');

        $company = Auth::user()->company;
        abort_unless($company && $company->active, 403, 'La empresa se encuentra desactivada.');

        return $companyId;
    }

    public function index()
    {
        $employees = Employee::where('company_id', $this->companyId())
            ->orderBy('last_name')
            ->orderBy('name')
            ->paginate(15);

        $pinValues = $employees->getCollection()
            ->mapWithKeys(fn (Employee $employee) => [
                $employee->id => $this->decryptPin($employee),
            ]);

        return view('employees.index', compact('employees', 'pinValues'));
    }

    public function create()
    {
        return view('employees.create');
    }

    public function store(Request $request)
    {
        $companyId = $this->companyId();

        $validated = $request->validate([
            'employee_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('employees', 'employee_number')
                    ->where('company_id', $companyId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'hire_date' => ['nullable', 'date'],
            'position' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'work_schedules' => ['nullable', 'array'],
            'work_schedules.*.name' => ['nullable', 'string', 'max:100'],
            'work_schedules.*.start' => ['nullable', 'date_format:H:i'],
            'work_schedules.*.end' => ['nullable', 'date_format:H:i'],
            'work_schedules.*.days' => ['nullable', 'array'],
            'rest_days' => ['nullable', 'array'],
        ]);

        // Generar un PIN de cuatro dígitos exclusivo de la empresa.
        do {
            $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

            $pinExists = Employee::where('company_id', $companyId)
                ->get(['pin_hash'])
                ->contains(fn ($employee) => Hash::check($pin, $employee->pin_hash));

        } while ($pinExists);

        Employee::create([
            ...$validated,
            'company_id' => $companyId,
            'pin_hash' => Hash::make($pin),
            'pin_encrypted' => Crypt::encryptString($pin),
            'work_schedule' => $this->normalizeSchedules(
                $request->input('work_schedules', []),
                $request->input('rest_days', [])
            ),
            'active' => true,
        ]);

        Auth::user()->company->syncBillingFee();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Colaborador registrado correctamente.')
            ->with('generated_pin', $pin);
    }

    public function edit(Employee $employee)
    {
        abort_unless(
            $employee->company_id === $this->companyId(),
            404
        );

        $pinValue = $this->decryptPin($employee);
        $scheduleData = $this->scheduleForForm($employee->work_schedule);

        return view('employees.edit', compact('employee', 'pinValue', 'scheduleData'));
    }

    public function update(Request $request, Employee $employee)
    {
        abort_unless(
            $employee->company_id === $this->companyId(),
            404
        );

        $validated = $request->validate([
            'employee_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('employees', 'employee_number')
                    ->where('company_id', $this->companyId())
                    ->ignore($employee->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'hire_date' => ['nullable', 'date'],
            'position' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'work_schedules' => ['nullable', 'array'],
            'work_schedules.*.name' => ['nullable', 'string', 'max:100'],
            'work_schedules.*.start' => ['nullable', 'date_format:H:i'],
            'work_schedules.*.end' => ['nullable', 'date_format:H:i'],
            'work_schedules.*.days' => ['nullable', 'array'],
            'rest_days' => ['nullable', 'array'],
        ]);

        $validated['work_schedule'] = $this->normalizeSchedules(
            $request->input('work_schedules', []),
            $request->input('rest_days', [])
        );
        $employee->update($validated);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Colaborador actualizado correctamente.');
    }

    public function reactivate(Employee $employee)
    {
        abort_unless(
            $employee->company_id === $this->companyId(),
            404
        );

        $employee->update(['active' => true]);
        $employee->company->syncBillingFee();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Colaborador reactivado correctamente.')
            ->with('generated_pin', $this->decryptPin($employee));
    }

    public function destroy(Employee $employee)
    {
        abort_unless(
            $employee->company_id === $this->companyId(),
            404
        );

        // No eliminamos al colaborador: conservamos su historial.
        $employee->update(['active' => false]);
        $employee->company->syncBillingFee();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Colaborador desactivado correctamente.');
    }

    private function normalizeSchedules(array $schedules, array $restDays): array
    {
        $allowedDays = [
            'monday', 'tuesday', 'wednesday', 'thursday',
            'friday', 'saturday', 'sunday',
        ];

        $normalizedSchedules = [];

        foreach ($schedules as $schedule) {
            $days = array_values(array_intersect(
                $allowedDays,
                (array) ($schedule['days'] ?? [])
            ));

            $start = trim((string) ($schedule['start'] ?? ''));
            $end = trim((string) ($schedule['end'] ?? ''));

            if (empty($days) || $start === '' || $end === '') {
                continue;
            }

            $normalizedSchedules[] = [
                'name' => trim((string) ($schedule['name'] ?? '')) ?: 'Horario',
                'start' => $start,
                'end' => $end,
                'days' => $days,
            ];
        }

        return [
            'schedules' => $normalizedSchedules,
            'rest_days' => array_values(array_intersect($allowedDays, $restDays)),
        ];
    }

    private function scheduleForForm(?array $workSchedule): array
    {
        if (!$workSchedule) {
            return [
                'schedules' => [[
                    'name' => 'Horario habitual',
                    'start' => '08:00',
                    'end' => '17:00',
                    'days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                ]],
                'rest_days' => ['saturday', 'sunday'],
            ];
        }

        if (isset($workSchedule['schedules'])) {
            return [
                'schedules' => $workSchedule['schedules'],
                'rest_days' => $workSchedule['rest_days'] ?? [],
            ];
        }

        $grouped = [];

        foreach ($workSchedule as $day => $settings) {
            if (($settings['rest'] ?? false) === true) {
                continue;
            }

            $start = $settings['start'] ?? null;
            $end = $settings['end'] ?? null;

            if (!$start || !$end) {
                continue;
            }

            $key = $start . '|' . $end;

            $grouped[$key]['name'] ??= 'Horario';
            $grouped[$key]['start'] = $start;
            $grouped[$key]['end'] = $end;
            $grouped[$key]['days'][] = $day;
        }

        $restDays = [];

        foreach ($workSchedule as $day => $settings) {
            if (($settings['rest'] ?? false) === true) {
                $restDays[] = $day;
            }
        }

        return [
            'schedules' => array_values($grouped),
            'rest_days' => $restDays,
        ];
    }

    private function decryptPin(Employee $employee): ?string
    {
        if (!$employee->pin_encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($employee->pin_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
