
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo colaborador | ASISPRO</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f3f6fb; color: #26364b; }
        .sidebar { position: fixed; width: 240px; height: 100vh; background: #14243a; padding: 25px 15px; color: white; }
        .logo { font-size: 27px; font-weight: bold; color: #55a4ff; padding: 10px; margin-bottom: 35px; }
        .menu a { display: block; padding: 14px; color: #c4d0df; text-decoration: none; border-radius: 8px; margin-bottom: 7px; font-size: 14px; }
        .menu a:hover, .menu .selected { background: #263c57; color: white; }
        .main { margin-left: 240px; padding: 30px 15px; }
        .container { max-width: 850px; margin: auto; }
        .header { margin-bottom: 25px; }
        .header h1 { margin-bottom: 8px; }
        .header p { color: #8290a3; font-size: 14px; }
        .card { background: white; padding: 30px; border-radius: 13px; box-shadow: 0 5px 20px #00000008; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .field { margin-bottom: 16px; }
        .full { grid-column: 1 / -1; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 8px; }
        input { width: 100%; padding: 12px; border: 1px solid #dce3ed; border-radius: 7px; font-size: 14px; }
        input:focus { outline: none; border-color: #2678d8; }
        .section { font-weight: bold; margin: 25px 0 18px; padding-bottom: 12px; border-bottom: 1px solid #edf0f5; }
        .button { display: inline-block; border: 0; padding: 13px 20px; background: #2678d8; color: white; border-radius: 8px; text-decoration: none; cursor: pointer; font-weight: bold; }
        .secondary { background: #e9eef5; color: #26364b; }
        .error { color: #dc4141; font-size: 12px; margin-top: 5px; }
        .errors { background: #fff0f0; color: #a92e2e; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        @media(max-width:650px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .logo { margin-bottom: 10px; }
            .menu { display: flex; flex-wrap: wrap; }
            .menu a { padding: 10px; }
            .main { margin-left: 0; padding: 18px 15px; }
            .grid { grid-template-columns: 1fr; }
            .full { grid-column: auto; }
            .card { padding: 20px; }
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
<div class="container">

    <div class="header">
        <h1>Registrar colaborador</h1>
        <p>Agrega un nuevo integrante a tu empresa.</p>
    </div>

    <div class="card">

        @if ($errors->any())
            <div class="errors">
                <strong>Revisa los siguientes errores:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('employees.store') }}">
            @csrf

            <div class="section">Información personal</div>

            <div class="grid">
                <div class="field">
                    <label>Número de empleado *</label>
                    <input name="employee_number" value="{{ old('employee_number') }}" placeholder="EMP-001" required>
                    @error('employee_number') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label>Nombre *</label>
                    <input name="name" value="{{ old('name') }}" placeholder="Nombre" required>
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label>Apellidos *</label>
                    <input name="last_name" value="{{ old('last_name') }}" placeholder="Apellidos" required>
                    @error('last_name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label>Teléfono</label>
                    <input name="phone" value="{{ old('phone') }}" placeholder="Teléfono">
                </div>

                <div class="field full">
                    <label>Correo electrónico</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="colaborador@correo.com">
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="section">Información laboral</div>

            <div class="grid">
                <div class="field">
                    <label>Puesto</label>
                    <input name="position" value="{{ old('position') }}" placeholder="Ej. Vendedor">
                </div>

                <div class="field">
                    <label>Departamento</label>
                    <input name="department" value="{{ old('department') }}" placeholder="Ej. Ventas">
                </div>

                <div class="field full">
                    <label>Fecha de contratación</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date') }}">
                </div>
            </div>

            <div class="section">Horarios y días de descanso</div>

            @php
                $oldSchedules = old('work_schedules', [[
                    'name' => 'Horario habitual',
                    'start' => '08:00',
                    'end' => '17:00',
                    'days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                ]]);
                $oldRestDays = old('rest_days', ['saturday', 'sunday']);
                $dayOptions = [
                    'monday' => 'Lunes', 'tuesday' => 'Martes', 'wednesday' => 'Miércoles',
                    'thursday' => 'Jueves', 'friday' => 'Viernes',
                    'saturday' => 'Sábado', 'sunday' => 'Domingo',
                ];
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
                        <div class="grid" style="margin-top:12px">
                            <div class="field">
                                <label>Nombre del horario</label>
                                <input name="work_schedules[{{ $scheduleIndex }}][name]" value="{{ $schedule['name'] ?? '' }}" placeholder="Ej. Horario matutino">
                            </div>
                            <div class="field">
                                <label>Días que aplica</label>
                                <div style="display:flex;flex-wrap:wrap;gap:8px">
                                    @foreach($dayOptions as $dayKey => $dayLabel)
                                        <label style="font-weight:normal;margin:0;padding:7px 9px;border:1px solid #dce3ed;border-radius:6px">
                                            <input type="checkbox" name="work_schedules[{{ $scheduleIndex }}][days][]" value="{{ $dayKey }}" {{ in_array($dayKey, $schedule['days'] ?? []) ? 'checked' : '' }}>
                                            {{ substr($dayLabel, 0, 3) }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="field">
                                <label>Hora de entrada</label>
                                <input type="time" name="work_schedules[{{ $scheduleIndex }}][start]" value="{{ $schedule['start'] ?? '' }}">
                            </div>
                            <div class="field">
                                <label>Hora de salida</label>
                                <input type="time" name="work_schedules[{{ $scheduleIndex }}][end]" value="{{ $schedule['end'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="button" id="add-schedule" class="button secondary" style="margin-top:12px">+ Agregar otro horario</button>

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
                    <div class="grid" style="margin-top:12px">
                        <div class="field"><label>Nombre del horario</label><input name="work_schedules[__INDEX__][name]" value="Horario especial" placeholder="Ej. Horario especial"></div>
                        <div class="field"><label>Días que aplica</label><div style="display:flex;flex-wrap:wrap;gap:8px">
                            @foreach($dayOptions as $dayKey => $dayLabel)
                                <label style="font-weight:normal;margin:0;padding:7px 9px;border:1px solid #dce3ed;border-radius:6px"><input type="checkbox" name="work_schedules[__INDEX__][days][]" value="{{ $dayKey }}"> {{ substr($dayLabel, 0, 3) }}</label>
                            @endforeach
                        </div></div>
                        <div class="field"><label>Hora de entrada</label><input type="time" name="work_schedules[__INDEX__][start]"></div>
                        <div class="field"><label>Hora de salida</label><input type="time" name="work_schedules[__INDEX__][end]"></div>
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
                    const html = scheduleTemplate.innerHTML.replaceAll('__INDEX__', index);
                    scheduleCards.insertAdjacentHTML('beforeend', html);
                    refreshScheduleLabels();
                });

                scheduleCards.addEventListener('click', function (event) {
                    if (event.target.classList.contains('remove-schedule')) {
                        event.target.closest('.schedule-card').remove();
                        refreshScheduleLabels();
                    }
                });
            </script>

            <p style="font-size:12px;color:#718096;margin-top:15px">
                ASISPRO generará automáticamente un PIN de cuatro dígitos para este colaborador.
            </p>

            <div style="display:flex;gap:10px;margin-top:25px;flex-wrap:wrap">
                <button class="button" type="submit">Guardar colaborador</button>
                <a class="button secondary" href="{{ route('employees.index') }}">Cancelar</a>
            </div>
        </form>

    </div>
</div>
</main>
</body>
</html>
