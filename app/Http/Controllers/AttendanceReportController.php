<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        $companyId = $this->companyId();
        $period = $request->string('period', 'daily')->toString();

        if (!in_array($period, ['daily', 'weekly', 'biweekly', 'monthly', 'custom'], true)) {
            $period = 'daily';
        }

        [$startDate, $endDate] = $this->datesFor($request, $period);

        $employees = Employee::where('company_id', $companyId)
            ->orderBy('last_name')
            ->orderBy('name')
            ->get();

        $selectedIds = $request->input('employee_ids', []);

        if (!is_array($selectedIds)) {
            $selectedIds = [];
        }

        $rows = $this->reportRows($companyId, $startDate, $endDate, $selectedIds);

        $company = Auth::user()->company;
        $billingBlocked = $company->hasBillingDebt();
        $billingSummary = $company->billingDebtSummary();

        return view('attendance.reports', compact(
            'period',
            'startDate',
            'endDate',
            'employees',
            'selectedIds',
            'rows',
            'billingBlocked',
            'billingSummary'
        ));
    }

    public function exportExcel(Request $request)
    {
        $company = Auth::user()->company;

        if ($company && $company->hasBillingDebt()) {
            return redirect()
                ->route('attendance.reports')
                ->with('billing_error', $this->billingBlockMessage($company));
        }

        [$startDate, $endDate, $rows] = $this->reportData($request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Asistencia');

        $headers = [
            'Fecha', 'Numero empleado', 'Colaborador', 'Departamento',
            'Entrada', 'Inicios de descanso', 'Regresos de descanso',
            'Salida', 'Horas trabajadas', 'Estado',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:J1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:J1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2678D8');

        $rowNumber = 2;

        foreach ($rows as $row) {
            $sheet->fromArray([[
                $row['date'],
                $row['employee']->employee_number,
                $row['employee']->name . ' ' . $row['employee']->last_name,
                $row['employee']->department ?: '',
                $row['entry']?->recorded_at->format('H:i:s') ?: '',
                $row['break_starts']->map(fn ($record) => $record->recorded_at->format('H:i:s'))->implode(' | '),
                $row['break_ends']->map(fn ($record) => $record->recorded_at->format('H:i:s'))->implode(' | '),
                $row['exit']?->recorded_at->format('H:i:s') ?: '',
                $this->workedTime($row['worked_minutes']),
                $this->stateLabel($row['state']),
            ]], null, "A{$rowNumber}");

            $rowNumber++;
        }

        foreach (range('A', 'J') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:J' . max(1, $rowNumber - 1));

        $filename = 'reporte-asistencia-' . $startDate->format('Y-m-d')
            . '-a-' . $endDate->format('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $company = Auth::user()->company;

        if ($company && $company->hasBillingDebt()) {
            return redirect()
                ->route('attendance.reports')
                ->with('billing_error', $this->billingBlockMessage($company));
        }

        [$startDate, $endDate, $rows] = $this->reportData($request);
        $company = Auth::user()->company;

        $html = view('attendance.report-pdf', compact(
            'company',
            'startDate',
            'endDate',
            'rows'
        ))->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'reporte-asistencia-' . $startDate->format('Y-m-d')
            . '-a-' . $endDate->format('Y-m-d') . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function reportData(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,biweekly,monthly,custom'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'employee_ids' => ['nullable', 'array'],
            'employee_ids.*' => ['integer'],
        ]);

        $companyId = $this->companyId();
        $period = $validated['period'] ?? 'daily';
        [$startDate, $endDate] = $this->datesFor($request, $period);
        $selectedIds = $validated['employee_ids'] ?? [];
        $rows = $this->reportRows($companyId, $startDate, $endDate, $selectedIds);

        return [$startDate, $endDate, $rows];
    }

    private function billingBlockMessage($company): string
    {
        $debt = $company->billingDebtSummary();

        return 'Para poder descargar reportes debes cubrir los pagos atrasados por un total de $'
            . number_format($debt['total_debt'], 2)
            . ', que incluye los pagos vencidos más el 30% de gastos administrativos.';
    }

    private function companyId(): int
    {
        $companyId = Auth::user()->company_id;
        abort_if(!$companyId, 403, 'Usuario sin empresa asignada.');

        $company = Auth::user()->company;
        abort_unless($company && $company->active, 403, 'La empresa se encuentra desactivada.');

        return $companyId;
    }

    private function datesFor(Request $request, string $period): array
    {
        if ($period === 'custom') {
            $startDate = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'))->startOfDay()
                : today()->startOfDay();

            $endDate = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'))->endOfDay()
                : today()->endOfDay();

            if ($endDate->lt($startDate)) {
                $endDate = $startDate->copy()->endOfDay();
            }

            return [$startDate, $endDate];
        }

        return match ($period) {
            'weekly' => [today()->startOfWeek()->startOfDay(), today()->endOfWeek()->endOfDay()],
            'biweekly' => [today()->subDays(13)->startOfDay(), today()->endOfDay()],
            'monthly' => [today()->startOfMonth()->startOfDay(), today()->endOfMonth()->endOfDay()],
            default => [today()->startOfDay(), today()->endOfDay()],
        };
    }

    private function reportRows(int $companyId, Carbon $startDate, Carbon $endDate, array $selectedIds)
    {
        $query = AttendanceRecord::where('company_id', $companyId)
            ->with('employee')
            ->whereBetween('recorded_at', [$startDate, $endDate])
            ->orderBy('recorded_at')
            ->orderBy('id');

        $selectedIds = array_values(array_filter($selectedIds, fn ($id) => $id !== 'all'));

        if (!empty($selectedIds)) {
            $query->whereIn('employee_id', $selectedIds);
        }

        return $query->get()
            ->groupBy(fn ($record) => $record->employee_id . '|' . $record->recorded_at->format('Y-m-d'))
            ->map(function ($records) {
                $employee = $records->first()->employee;

                if (!$employee) {
                    return null;
                }

                $entry = $records->firstWhere('type', 'entry');
                $breakStarts = $records->where('type', 'break_start')->values();
                $breakEnds = $records->where('type', 'break_end')->values();
                $exit = $records->where('type', 'exit')->last();

                $last = $records->sortByDesc('recorded_at')->first();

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
                    'date' => $records->first()->recorded_at->format('Y-m-d'),
                    'employee' => $employee,
                    'entry' => $entry,
                    'break_starts' => $breakStarts,
                    'break_ends' => $breakEnds,
                    'exit' => $exit,
                    'worked_minutes' => $workedMinutes,
                    'state' => $this->stateFor($last?->type),
                ];
            })
            ->filter()
            ->sortBy([
                ['employee.last_name', 'asc'],
                ['employee.name', 'asc'],
                ['date', 'asc'],
            ])
            ->values();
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

    private function workedTime(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $remainingMinutes);
    }

    private function stateLabel(string $state): string
    {
        return match ($state) {
            'working' => 'Trabajando',
            'on_break' => 'En descanso',
            'finished' => 'Jornada finalizada',
            default => 'Fuera de jornada',
        };
    }
}
