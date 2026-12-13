
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar colaborador | ASISPRO</title>
    <style>
        body { margin:0; background:#f3f6fb; font-family:Arial,sans-serif; color:#26364b; }
        .sidebar { position:fixed; width:240px; height:100vh; background:#14243a; padding:25px 15px; color:white; box-sizing:border-box; }
        .logo { font-size:27px; font-weight:bold; color:#55a4ff; padding:10px; margin-bottom:35px; }
        .menu a { display:block; padding:14px; color:#c4d0df; text-decoration:none; border-radius:8px; margin-bottom:7px; font-size:14px; }
        .menu a:hover, .menu .selected { background:#263c57; color:white; }
        .main { margin-left:240px; padding:25px; }
        .card { max-width:700px; margin:0 auto; background:white; padding:30px; border-radius:12px; }
        label { display:block; margin:15px 0 7px; font-size:13px; font-weight:bold; }
        input { width:100%; padding:12px; border:1px solid #dce3ed; border-radius:7px; box-sizing:border-box; }
        button, .back { display:inline-block; padding:12px 18px; background:#2678d8; color:white; border:0; border-radius:7px; text-decoration:none; cursor:pointer; margin-top:20px; }
        .back { background:#e9eef5; color:#26364b; margin-left:8px; }
        .error { color:#c33; font-size:12px; }
        @media(max-width:650px) {
            .sidebar { position:relative; width:100%; height:auto; }
            .logo { margin-bottom:10px; }
            .menu { display:flex; flex-wrap:wrap; }
            .menu a { padding:10px; }
            .main { margin-left:0; padding:18px; }
            .card { padding:20px; }
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="logo">ASISPRO</div>
    <nav class="menu">
        <a href="{{ route('dashboard') }}">⌂ Dashboard</a>
        <a href="{{ route('employees.index') }}" class="selected">♙ Colaboradores</a>
        <a href="{{ route('attendance.reports') }}">▦ Reportes</a>
        <a href="{{ route('attendance.terminal', ['token' => Auth::user()->company->terminal_token]) }}" target="_blank">◷ Terminal de asistencia</a>
    </nav>
</aside>

<main class="main">
<div class="card">
    <h2>Editar colaborador</h2>
    <p>Actualiza la información del trabajador.</p>

    @if($errors->any())
        <div class="error">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('employees.update', $employee) }}">
        @csrf
        @method('PUT')

        <label>Número de empleado</label>
        <input name="employee_number" value="{{ old('employee_number', $employee->employee_number) }}" required>

        <label>Nombre</label>
        <input name="name" value="{{ old('name', $employee->name) }}" required>

        <label>Apellidos</label>
        <input name="last_name" value="{{ old('last_name', $employee->last_name) }}" required>

        <label>Correo electrónico</label>
        <input type="email" name="email" value="{{ old('email', $employee->email) }}">

        <label>Teléfono</label>
        <input name="phone" value="{{ old('phone', $employee->phone) }}">

        <label>Puesto</label>
        <input name="position" value="{{ old('position', $employee->position) }}">

        <label>Departamento</label>
        <input name="department" value="{{ old('department', $employee->department) }}">

        <label>Fecha de contratación</label>
        <input type="date" name="hire_date" value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}">

        @if($pinValue)
            <label>PIN de acceso</label>
            <input value="{{ $pinValue }}" readonly style="background:#eef4fb;color:#14243a;font-size:20px;letter-spacing:5px;text-align:center">
            <small>Este PIN no cambia al guardar los datos del colaborador.</small>
        @else
            <small style="display:block;color:#9a5b20;margin-top:12px">Este colaborador fue registrado antes de habilitar el PIN recuperable. Puede consultarse con el número de empleado o deberá asignarse uno nuevo desde la administración.</small>
        @endif

        <h3 style="margin-top:25px">Horarios y días de descanso</h3>
        @php
            $dayOptions = [
                'monday' => 'Lunes', 'tuesday' => 'Martes', 'wednesday' => 'Miércoles',
                'thursday' => 'Jueves', 'friday' => 'Viernes',
                'saturday' => 'Sábado', 'sunday' => 'Domingo',
            ];
            $oldSchedules = old('work_schedules', $scheduleData['schedules']);
            $oldRestDays = old('rest_days', $scheduleData['rest_days']);
        @endphp

        <div id="schedule-cards" style="display:grid;gap:12px">
            @foreach($oldSchedules as $scheduleIndex => $schedule)
                <div class="schedule-card" style="border:1px solid #dce3ed;border-radius:10px;padding:16px">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                        <strong>Horario {{ $scheduleIndex + 1 }}</strong>
                        @if($scheduleIndex > 0)
                            <button type="button" class="remove-schedule" style="border:0;background:#fff0f0;color:#c33;border-radius:6px;padding:7px 10px;cursor:pointer">Eliminar</button>
                        @endif
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
                        <div><label>Nombre del horario</label><input name="work_schedules[{{ $scheduleIndex }}][name]" value="{{ $schedule['name'] ?? '' }}"></div>
                        <div><label>Días que aplica</label><div style="display:flex;flex-wrap:wrap;gap:8px">
                            @foreach($dayOptions as $dayKey => $dayLabel)
                                <label style="font-weight:normal;margin:0;padding:7px 9px;border:1px solid #dce3ed;border-radius:6px">
                                    <input type="checkbox" name="work_schedules[{{ $scheduleIndex }}][days][]" value="{{ $dayKey }}" {{ in_array($dayKey, $schedule['days'] ?? []) ? 'checked' : '' }}>
                                    {{ substr($dayLabel, 0, 3) }}
                                </label>
                            @endforeach
                        </div></div>
                        <div><label>Hora de entrada</label><input type="time" name="work_schedules[{{ $scheduleIndex }}][start]" value="{{ $schedule['start'] ?? '' }}"></div>
                        <div><label>Hora de salida</label><input type="time" name="work_schedules[{{ $scheduleIndex }}][end]" value="{{ $schedule['end'] ?? '' }}"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" id="add-schedule" style="margin-top:12px;padding:11px 16px;background:#e9eef5;color:#26364b;border:0;border-radius:7px;cursor:pointer">+ Agregar otro horario</button>

        <div style="margin-top:18px">
            <label>Días de descanso</label>
            <div style="display:flex;flex-wrap:wrap;gap:8px">
                @foreach($dayOptions as $dayKey => $dayLabel)
                    <label style="font-weight:normal;padding:8px 10px;border:1px solid #dce3ed;border-radius:7px">
                        <input type="checkbox" name="rest_days[]" value="{{ $dayKey }}" {{ in_array($dayKey, $oldRestDays) ? 'checked' : '' }}>
                        {{ $dayLabel }}
                    </label>
                @endforeach
            </div>
        </div>

        <template id="schedule-template">
            <div class="schedule-card" style="border:1px solid #dce3ed;border-radius:10px;padding:16px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><strong>Horario nuevo</strong><button type="button" class="remove-schedule" style="border:0;background:#fff0f0;color:#c33;border-radius:6px;padding:7px 10px;cursor:pointer">Eliminar</button></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
                    <div><label>Nombre del horario</label><input name="work_schedules[__INDEX__][name]" value="Horario especial"></div>
                    <div><label>Días que aplica</label><div style="display:flex;flex-wrap:wrap;gap:8px">
                        @foreach($dayOptions as $dayKey => $dayLabel)
                            <label style="font-weight:normal;margin:0;padding:7px 9px;border:1px solid #dce3ed;border-radius:6px"><input type="checkbox" name="work_schedules[__INDEX__][days][]" value="{{ $dayKey }}"> {{ substr($dayLabel, 0, 3) }}</label>
                        @endforeach
                    </div></div>
                    <div><label>Hora de entrada</label><input type="time" name="work_schedules[__INDEX__][start]"></div>
                    <div><label>Hora de salida</label><input type="time" name="work_schedules[__INDEX__][end]"></div>
                </div>
            </div>
        </template>

        <script>
            const scheduleCards = document.getElementById('schedule-cards');
            const scheduleTemplate = document.getElementById('schedule-template');

            function refreshScheduleLabels() {
                scheduleCards.querySelectorAll('.schedule-card').forEach((card, index) => {
                    const title = card.querySelector('strong');
                    if (title) title.textContent = 'Horario ' + (index + 1);
                });
            }

            document.getElementById('add-schedule').addEventListener('click', function () {
                const index = scheduleCards.querySelectorAll('.schedule-card').length;
                scheduleCards.insertAdjacentHTML('beforeend', scheduleTemplate.innerHTML.replaceAll('__INDEX__', index));
                refreshScheduleLabels();
            });

            scheduleCards.addEventListener('click', function (event) {
                if (event.target.classList.contains('remove-schedule')) {
                    event.target.closest('.schedule-card').remove();
                    refreshScheduleLabels();
                }
            });
        </script>

        <button type="submit">Guardar cambios</button>
        <a class="back" href="{{ route('employees.index') }}">Cancelar</a>
    </form>
</div>
</main>
</body>
</html>
