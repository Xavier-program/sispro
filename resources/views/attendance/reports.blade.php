<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportes de asistencia | ASISPRO</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f3f6fb; color: #26364b; }
        .sidebar { position: fixed; width: 240px; height: 100vh; background: #14243a; padding: 25px 15px; color: white; }
        .logo { font-size: 27px; font-weight: bold; color: #55a4ff; padding: 10px; margin-bottom: 35px; }
        .menu a { display: block; padding: 14px; color: #c4d0df; text-decoration: none; border-radius: 8px; margin-bottom: 7px; font-size: 14px; }
        .menu a:hover, .menu .selected { background: #263c57; color: white; }
        .main { margin-left: 240px; padding: 30px; }
        .topbar { display: flex; justify-content: space-between; align-items: flex-start; gap: 15px; margin-bottom: 24px; }
        .topbar h1 { margin: 0 0 7px; font-size: 25px; }
        .company-name { color: #2678d8; font-weight: bold; }
        .section { background: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 4px 15px #00000008; }
        .section h2 { margin: 0 0 18px; font-size: 18px; }
        .filters { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }
        .field label, .employee-picker legend { display: block; font-size: 12px; font-weight: bold; margin-bottom: 7px; }
        select, input[type="date"] { width: 100%; height: 42px; border: 1px solid #dce3ed; border-radius: 7px; padding: 8px 10px; color: #26364b; background: white; }
        .employee-picker { margin-top: 18px; }
        .employee-picker fieldset { border: 0; margin: 0; padding: 0; }
        .employee-options { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; max-height: 220px; overflow-y: auto; }
        .employee-option { display: flex; align-items: flex-start; gap: 8px; padding: 10px; border: 1px solid #e5eaf1; border-radius: 8px; font-size: 12px; }
        .employee-option input { margin-top: 2px; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
        .button { border: 0; border-radius: 7px; padding: 11px 16px; background: #2678d8; color: white; text-decoration: none; cursor: pointer; font-size: 13px; }
        .button.secondary { background: #e9eef5; color: #26364b; }
        .billing-block { background:#fff0f0; border:1px solid #ffd1d1; border-radius:10px; padding:18px; margin-bottom:16px; color:#9f2d2d; }
        .billing-block strong { display:block; font-size:15px; margin-bottom:6px; }
        .billing-block span { display:block; font-size:13px; line-height:1.5; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 950px; }
        th, td { padding: 12px 9px; border-bottom: 1px solid #edf0f5; text-align: left; font-size: 12px; }
        th { color: #8290a3; }
        .empty { text-align: center; color: #8290a3; padding: 30px 10px; }
        .state { display: inline-block; padding: 5px 8px; border-radius: 20px; font-size: 10px; font-weight: bold; }
        .state.not_started { background: #edf0f5; color: #66758a; }
        .state.working { background: #e4f8ec; color: #137a46; }
        .state.on_break { background: #fff0dc; color: #a15a20; }
        .state.finished { background: #fff0f0; color: #c33d3d; }
        @media(max-width:950px) { .employee-options { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media(max-width:650px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .menu { display: flex; flex-wrap: wrap; }
            .menu a { padding: 10px; }
            .main { margin-left: 0; padding: 18px; }
            .filters { grid-template-columns: 1fr; }
            .employee-options { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="logo">ASISPRO</div>
    <nav class="menu">
        <a href="{{ route('dashboard') }}">⌂ Dashboard</a>
        <a href="{{ route('employees.index') }}">♙ Colaboradores</a>
        <a href="{{ route('attendance.reports') }}" class="selected">▦ Reportes</a>
        <a href="{{ route('attendance.terminal', ['token' => Auth::user()->company->terminal_token]) }}" target="_blank">◷ Terminal de asistencia</a>
    </nav>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <h1>Reportes de asistencia</h1>
            <div class="company-name">{{ Auth::user()->company->name }}</div>
        </div>
    </div>

    @if($billingBlocked)
        <div class="billing-block">
            <strong>Reportes suspendidos por adeudo</strong>
            <span>Para poder visualizar, descargar o imprimir reportes debes cubrir los pagos atrasados por un total de <strong>${{ number_format($billingSummary['total_debt'], 2) }}</strong>.</span>
            <span>{{ $billingSummary['overdue_months'] }} mes(es) atrasado(s): ${{ number_format($billingSummary['base_debt'], 2) }} + 30% administrativo: ${{ number_format($billingSummary['administrative_fee'], 2) }}.</span>
        </div>
    @endif

    <form method="GET" class="section">
        <h2>Filtros del reporte</h2>

        <div class="filters">
            <div class="field">
                <label for="period">Periodo</label>
                <select id="period" name="period">
                    <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Diario</option>
                    <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>Semanal</option>
                    <option value="biweekly" {{ $period === 'biweekly' ? 'selected' : '' }}>Quincenal</option>
                    <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>Mensual</option>
                    <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Personalizado</option>
                </select>
            </div>

            <div class="field">
                <label for="start_date">Desde</label>
                <input id="start_date" type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
            </div>

            <div class="field">
                <label for="end_date">Hasta</label>
                <input id="end_date" type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
            </div>
        </div>

        <div class="employee-picker">
            <fieldset>
                <legend>Colaboradores</legend>
                <div class="employee-options">
                    <label class="employee-option">
                        <input type="checkbox" name="employee_ids[]" value="all" id="all-employees"
                            {{ empty($selectedIds) || in_array('all', $selectedIds) ? 'checked' : '' }}>
                        <span><strong>Todos los colaboradores</strong></span>
                    </label>

                    @foreach($employees as $employee)
                        <label class="employee-option">
                            <input class="employee-checkbox" type="checkbox" name="employee_ids[]" value="{{ $employee->id }}"
                                {{ in_array((string) $employee->id, array_map('strval', $selectedIds)) ? 'checked' : '' }}>
                            <span>
                                <strong>{{ $employee->name }} {{ $employee->last_name }}</strong><br>
                                N.º {{ $employee->employee_number }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div class="actions">
            <button class="button secondary" type="submit" {{ $billingBlocked ? 'disabled style=opacity:.55;cursor:not-allowed' : '' }}>Aplicar filtros</button>
            <button class="button" type="submit" formaction="{{ route('attendance.reports.export.excel') }}" {{ $billingBlocked ? 'disabled style=opacity:.55;cursor:not-allowed' : '' }}>Exportar a Excel</button>
            <button class="button" type="submit" formaction="{{ route('attendance.reports.export.pdf') }}" {{ $billingBlocked ? 'disabled style=opacity:.55;cursor:not-allowed' : '' }}>Descargar PDF</button>
        </div>
    </form>

    @if(!$billingBlocked)
    <div class="section">
        <h2>Vista previa · {{ $startDate->format('d/m/Y') }} al {{ $endDate->format('d/m/Y') }}</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Colaborador</th>
                        <th>Número</th>
                        <th>Departamento</th>
                        <th>Entrada</th>
                        <th>Inicios descanso</th>
                        <th>Regresos</th>
                        <th>Salida</th>
                        <th>Horas trabajadas</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['employee']->name }} {{ $row['employee']->last_name }}</td>
                            <td>{{ $row['employee']->employee_number }}</td>
                            <td>{{ $row['employee']->department ?: '--' }}</td>
                            <td>{{ $row['entry']?->recorded_at->format('H:i:s') ?? '--' }}</td>
                            <td>
                                @forelse($row['break_starts'] as $record)
                                    {{ $record->recorded_at->format('H:i:s') }}@if(!$loop->last)<br>@endif
                                @empty -- @endforelse
                            </td>
                            <td>
                                @forelse($row['break_ends'] as $record)
                                    {{ $record->recorded_at->format('H:i:s') }}@if(!$loop->last)<br>@endif
                                @empty -- @endforelse
                            </td>
                            <td>{{ $row['exit']?->recorded_at->format('H:i:s') ?? '--' }}</td>
                            <td>
                                @php
                                    $hours = intdiv($row['worked_minutes'], 60);
                                    $minutes = $row['worked_minutes'] % 60;
                                @endphp
                                {{ sprintf('%02d:%02d', $hours, $minutes) }}
                            </td>
                            <td>
                                @php
                                    $labels = [
                                        'not_started' => 'Fuera de jornada',
                                        'working' => 'Trabajando',
                                        'on_break' => 'En descanso',
                                        'finished' => 'Jornada finalizada',
                                    ];
                                @endphp
                                <span class="state {{ $row['state'] }}">{{ $labels[$row['state']] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="10">No hay asistencias registradas en este periodo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</main>

<script>
    const allEmployees = document.getElementById('all-employees');
    const employeeCheckboxes = document.querySelectorAll('.employee-checkbox');

    allEmployees.addEventListener('change', function () {
        employeeCheckboxes.forEach(function (checkbox) {
            checkbox.checked = false;
        });
    });

    employeeCheckboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            if (this.checked) {
                allEmployees.checked = false;
            }
        });
    });
</script>
</body>
</html>
