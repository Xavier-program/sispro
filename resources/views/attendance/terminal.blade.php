
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ASISPRO | Control de asistencia</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #101d32, #203c5c);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            width: 100%;
            max-width: 460px;
            padding: 32px;
            border-radius: 18px;
            box-shadow: 0 15px 50px #0004;
        }

        .logo {
            color: #2678d8;
            font-size: 30px;
            font-weight: bold;
            text-align: center;
        }

        .subtitle {
            color: #8290a3;
            font-size: 11px;
            text-align: center;
            margin-top: 5px;
        }

        .clock {
            text-align: center;
            background: #f1f5fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 25px;
        }

        .clock strong {
            display: block;
            font-size: 28px;
            color: #26364b;
        }

        .clock span {
            color: #8290a3;
            font-size: 12px;
        }

        h2 {
            text-align: center;
            color: #26364b;
            margin-top: 25px;
        }

        .company {
            text-align: center;
            color: #2678d8;
            font-weight: bold;
        }

        .pin-input {
            width: 100%;
            padding: 16px;
            border: 2px solid #dce3ed;
            border-radius: 9px;
            text-align: center;
            font-size: 28px;
            letter-spacing: 12px;
            margin: 15px 0;
        }

        .pin-input:focus {
            outline: none;
            border-color: #2678d8;
        }

        .button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            font-size: 13px;
        }

        .consult {
            background: #2678d8;
        }

        .entry {
            background: #16834c;
        }

        .break {
            background: #d18a22;
        }

        .exit {
            background: #c33d3d;
        }

        .status {
            margin-top: 20px;
            padding: 16px;
            border-radius: 10px;
            background: #edf4ff;
            text-align: center;
        }

        .status strong {
            display: block;
            font-size: 17px;
            margin-bottom: 7px;
        }

        .success {
            background: #e4f8ec;
            color: #137a46;
            padding: 15px;
            border-radius: 9px;
            text-align: center;
            margin-top: 18px;
        }

        .error {
            background: #fff0f0;
            color: #c33;
            padding: 13px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 13px;
        }

        .footer {
            color: #a2adbb;
            font-size: 11px;
            text-align: center;
            margin-top: 25px;
        }

        .employee-name {
            font-size: 20px;
            font-weight: bold;
            color: #26364b;
        }

        .actions {
            margin-top: 20px;
        }

        .actions form {
            margin-bottom: 8px;
        }

        .employee-list {
            display: grid;
            gap: 8px;
            max-height: 260px;
            overflow-y: auto;
            margin: 12px 0 16px;
        }

        .employee-option {
            display: block;
            position: relative;
        }

        .employee-option input {
            position: absolute;
            opacity: 0;
        }

        .employee-option span {
            display: block;
            padding: 12px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            background: #fff;
            cursor: pointer;
        }

        .employee-option input:checked + span {
            border: 2px solid #2678d8;
            background: #edf4ff;
        }

        .employee-option strong,
        .employee-option small {
            display: block;
        }

        .employee-option small {
            display: none;
        }

        .employee-option {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
        }

        .employee-state {
            margin-left: 8px;
            padding: 5px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
        }

        .employee-state.not_started {
            background: #edf0f5;
            color: #66758a;
        }

        .employee-state.working {
            background: #e4f8ec;
            color: #137a46;
        }

        .employee-state.on_break {
            background: #fff0dc;
            color: #a15a20;
        }

        .employee-state.finished {
            background: #fff0f0;
            color: #c33d3d;
        }

        .change-employee {
            display: block;
            text-align: center;
            color: #2678d8;
            font-size: 12px;
            margin-top: 12px;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="logo">{{ $company->name }}</div>

    <div class="clock">
        <strong id="clock">--:--:--</strong>
        <span id="date"></span>
    </div>

    <h2>Control de asistencia</h2>

    @if(session('success'))
        <div class="success">
            <strong>{{ session('success') }}</strong>

            <p>{{ session('employee_name') }}</p>

            <p>
                Fecha y hora del registro:
                <strong>{{ session('recorded_time') }}</strong>
            </p>
        </div>
    @endif

    @if($errors->any())
        <div class="error">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <h3 style="text-align:center;color:#26364b">
        Identificación del colaborador
    </h3>

    @if(!isset($employee))
    <form method="POST"
          action="{{ route('attendance.status', ['token' => $token]) }}">

        @csrf

        <div class="employee-list">
            @forelse($employees as $employeeOption)
                <label class="employee-option">
                    <input
                        type="radio"
                        name="employee_id"
                        value="{{ $employeeOption->id }}"
                        {{ (string) old('employee_id') === (string) $employeeOption->id ? 'checked' : '' }}
                        required
                    >
                    <span>
                        <strong>{{ $employeeOption->name }} {{ $employeeOption->last_name }}</strong>
                    </span>
                    @php
                        $employeeState = $employeeStates[$employeeOption->id] ?? 'not_started';
                        $employeeStateLabels = [
                            'not_started' => 'Fuera de jornada',
                            'working' => 'Trabajando',
                            'on_break' => 'En descanso',
                            'finished' => 'Jornada finalizada',
                        ];
                    @endphp
                    <span class="employee-state {{ $employeeState }}" data-state="{{ $employeeState }}">
                        {{ $employeeStateLabels[$employeeState] }}
                    </span>
                </label>
            @empty
                <div class="error">No hay colaboradores activos registrados.</div>
            @endforelse
        </div>

        @if($employees->isNotEmpty())
        <input
            class="pin-input"
            type="password"
            name="pin"
            maxlength="4"
            minlength="4"
            pattern="[0-9]{4}"
            inputmode="numeric"
            autocomplete="off"
            placeholder="••••"
            value="{{ old('pin') }}"
            required
            autofocus
        >

        <button class="button consult" id="terminal-action-button" type="submit">
            SELECCIONA TU NOMBRE
        </button>
        @endif

    </form>
    @endif

    @isset($employee)

        <div class="status">

            <div class="employee-name">
                {{ $employee->name }} {{ $employee->last_name }}
            </div>

            @if($state === 'not_started')
                <strong style="color:#16834c">
                    JORNADA SIN INICIAR
                </strong>
                Puedes registrar tu entrada.
            @elseif($state === 'working')
                <strong style="color:#16834c">
                    TRABAJANDO
                </strong>
                Tu jornada está activa.
            @elseif($state === 'on_break')
                <strong style="color:#d18a22">
                    EN DESCANSO
                </strong>
                Tu descanso está en curso.
            @elseif($state === 'finished')
                <strong style="color:#c33d3d">
                    JORNADA FINALIZADA
                </strong>
                Ya registraste tu salida.
            @endif

            @if($last)
                <p>
                    Último movimiento:
                    <strong>
                        {{ $last->recorded_at->format('d/m/Y H:i:s') }}
                    </strong>
                </p>
            @endif

        </div>

        <div class="actions">

            @if($state === 'not_started')

                <form method="POST"
                      action="{{ route('attendance.record', ['token' => $token]) }}">
                    @csrf
                    <input type="hidden" name="type" value="entry">

                    <button class="button entry" type="submit">
                        REGISTRAR INGRESO
                    </button>
                </form>

            @elseif($state === 'working')

                <form method="POST"
                      action="{{ route('attendance.record', ['token' => $token]) }}">
                    @csrf
                    <input type="hidden" name="type" value="break_start">

                    <button class="button break" type="submit">
                        SALIR A DESCANSO
                    </button>
                </form>

                <form method="POST"
                      action="{{ route('attendance.record', ['token' => $token]) }}">
                    @csrf
                    <input type="hidden" name="type" value="exit">

                    <button class="button exit" type="submit"
                            onclick="return confirm('¿Confirmas que deseas registrar tu salida?')">
                        REGISTRAR SALIDA DE JORNADA
                    </button>
                </form>

            @elseif($state === 'on_break')

                <form method="POST"
                      action="{{ route('attendance.record', ['token' => $token]) }}">
                    @csrf
                    <input type="hidden" name="type" value="break_end">

                    <button class="button entry" type="submit">
                        REGRESAR DE DESCANSO
                    </button>
                </form>

            @elseif($state === 'finished')

                <p style="text-align:center;color:#8290a3">
                    Gracias por registrar tu jornada.
                </p>

            @endif

        </div>

        <a class="change-employee"
           href="{{ route('attendance.terminal', ['token' => $token, 'reset' => 1]) }}">
            Seleccionar otro colaborador
        </a>

    @endisset

    <div class="footer">
        ASISPRO © 2026 · Sistema de asistencia
    </div>

</div>

<script>
    function updateClock() {
        const now = new Date();

        document.getElementById('clock').textContent =
            now.toLocaleTimeString('es-MX', {
                hour12: false
            });

        document.getElementById('date').textContent =
            now.toLocaleDateString('es-MX', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
    }

    updateClock();
    setInterval(updateClock, 1000);

    const employeeRadios = document.querySelectorAll('input[name="employee_id"]');
    const actionButton = document.getElementById('terminal-action-button');

    const actionLabels = {
        not_started: 'REGISTRAR INGRESO',
        working: 'VER OPCIONES DE JORNADA',
        on_break: 'REGRESAR DE DESCANSO',
        finished: 'JORNADA FINALIZADA'
    };

    employeeRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (!actionButton) return;

            const selectedState = radio.closest('.employee-option')
                .querySelector('[data-state]')?.dataset.state || 'not_started';

            actionButton.textContent = actionLabels[selectedState];
            actionButton.disabled = selectedState === 'finished';
            actionButton.style.opacity = selectedState === 'finished' ? '0.55' : '1';
        });
    });

    const successMessage = document.querySelector('.success');

    if (successMessage) {
        setTimeout(() => {
            successMessage.remove();
        }, 5000);
    }
</script>

</body>
</html>
