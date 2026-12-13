<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #26364b; font-size: 10px; }
        .header { border-bottom: 3px solid #2678d8; margin-bottom: 16px; padding-bottom: 10px; }
        .brand { color: #2678d8; font-size: 20px; font-weight: bold; }
        .company { font-size: 14px; margin-top: 4px; }
        .range { color: #66758a; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #2678d8; color: white; padding: 7px 5px; text-align: left; }
        td { border-bottom: 1px solid #dfe5ec; padding: 7px 5px; vertical-align: top; }
        .center { text-align: center; }
        .empty { color: #8290a3; padding: 30px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">ASISPRO</div>
        <div class="company">{{ $company->name }}</div>
        <div class="range">Reporte de asistencia · {{ $startDate->format('d/m/Y') }} al {{ $endDate->format('d/m/Y') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Colaborador</th>
                <th>Número</th>
                <th>Departamento</th>
                <th>Entrada</th>
                <th>Descansos</th>
                <th>Salida</th>
                <th>Horas trabajadas</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $labels = [
                        'not_started' => 'Fuera de jornada',
                        'working' => 'Trabajando',
                        'on_break' => 'En descanso',
                        'finished' => 'Jornada finalizada',
                    ];
                @endphp
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['employee']->name }} {{ $row['employee']->last_name }}</td>
                    <td>{{ $row['employee']->employee_number }}</td>
                    <td>{{ $row['employee']->department ?: '--' }}</td>
                    <td>{{ $row['entry']?->recorded_at->format('H:i:s') ?? '--' }}</td>
                    <td>
                        @if($row['break_starts']->isNotEmpty() || $row['break_ends']->isNotEmpty())
                            @foreach($row['break_starts'] as $index => $record)
                                Inicio: {{ $record->recorded_at->format('H:i:s') }}<br>
                            @endforeach
                            @foreach($row['break_ends'] as $index => $record)
                                Regreso: {{ $record->recorded_at->format('H:i:s') }}<br>
                            @endforeach
                        @else
                            --
                        @endif
                    </td>
                    <td>{{ $row['exit']?->recorded_at->format('H:i:s') ?? '--' }}</td>
                    @php
                        $hours = intdiv($row['worked_minutes'], 60);
                        $minutes = $row['worked_minutes'] % 60;
                    @endphp
                    <td>{{ sprintf('%02d:%02d', $hours, $minutes) }}</td>
                    <td>{{ $labels[$row['state']] }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="9">No hay asistencias registradas en este periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
