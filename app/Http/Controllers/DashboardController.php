<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\AttendanceRecord;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = Auth::user()->company_id;

        abort_if(!$companyId, 403, 'Usuario sin empresa asignada.');

        $company = Company::findOrFail($companyId);

        abort_unless($company->active, 403, 'La empresa se encuentra desactivada.');

        $employees = Employee::where('company_id', $companyId)
            ->where('active', true)
            ->count();

        // Último movimiento de cada trabajador durante el día.
        $latestRecords = AttendanceRecord::where('company_id', $companyId)
            ->whereDate('recorded_at', today())
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->unique('employee_id');

        $working = $latestRecords
            ->whereIn('type', ['entry', 'break_end'])
            ->count();

        $onBreak = $latestRecords
            ->where('type', 'break_start')
            ->count();

        $finished = $latestRecords
            ->where('type', 'exit')
            ->count();

        $dailyRecords = AttendanceRecord::where('company_id', $companyId)
    ->with('employee')
    ->whereDate('recorded_at', today())
    ->orderBy('recorded_at')
    ->orderBy('id')
    ->get()
    ->groupBy('employee_id')
    ->map(function ($records) {

        $employee = $records->first()->employee;

        $entry = $records->firstWhere('type', 'entry');
        $breakStarts = $records->where('type', 'break_start')->values();
        $breakEnds = $records->where('type', 'break_end')->values();
        $exit = $records->where('type', 'exit')->last();

        $workedMinutes = 0;

        if ($entry) {
            $workedUntil = $exit ? $exit->recorded_at : now();
            $workedMinutes = max(0, $entry->recorded_at->diffInMinutes($workedUntil, false));

            foreach ($breakStarts as $index => $breakStart) {
                $breakEnd = $breakEnds->get($index);

                if ($breakEnd) {
                    $workedMinutes -= max(0, $breakStart->recorded_at->diffInMinutes($breakEnd->recorded_at, false));
                } elseif (!$exit) {
                    $workedMinutes -= max(0, $breakStart->recorded_at->diffInMinutes(now(), false));
                }
            }

            $workedMinutes = max(0, $workedMinutes);
        }

        return [
            'employee' => $employee,
            'entry' => $entry,
            'breaks' => $breakStarts,
            'returns' => $breakEnds,
            'exit' => $exit,
            'worked_minutes' => $workedMinutes,
        ];
    });

        return view('dashboard', compact(
    'company',
    'employees',
    'working',
    'onBreak',
    'finished',
    'dailyRecords'
));
    }
}
