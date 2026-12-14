
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ASISPRO | Panel de administración</title>

    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }

        body {
            margin: 0;
            background: #f3f6fb;
            color: #26364b;
        }

        .sidebar {
            position: fixed;
            width: 240px;
            height: 100vh;
            background: #14243a;
            padding: 25px 15px;
            color: white;
        }

        .logo {
            font-size: 27px;
            font-weight: bold;
            color: #55a4ff;
            padding: 10px;
            margin-bottom: 35px;
        }

        .menu a {
            display: block;
            padding: 14px;
            color: #c4d0df;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 7px;
            font-size: 14px;
        }

        .menu a:hover, .menu .selected {
            background: #263c57;
            color: white;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .topbar h1 { margin: 0; font-size: 25px; }

        .company-name {
            color: #2678d8;
            font-weight: bold;
            margin-top: 7px;
        }

        .logout {
            border: none;
            background: #fff0f0;
            color: #c33;
            padding: 11px 16px;
            border-radius: 7px;
            cursor: pointer;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 23px;
            border-radius: 12px;
            box-shadow: 0 4px 15px #00000008;
        }

        .card small { color: #8290a3; }
        .card h2 { font-size: 32px; margin: 13px 0 0; }

        .blue { border-left: 4px solid #2678d8; }
        .green { border-left: 4px solid #16834c; }
        .orange { border-left: 4px solid #d18a22; }
        .red { border-left: 4px solid #c33d3d; }

        .section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 22px;
            box-shadow: 0 4px 15px #00000008;
        }

        .section h3 { margin-top: 0; }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
            padding: 14px 10px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            font-size: 13px;
        }

        th { color: #8290a3; }

        .type {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 11px;
        }

        .entry, .break_end { background: #e4f8ec; color: #16834c; }
        .break_start { background: #fff0dc; color: #a15a20; }
        .exit { background: #fff0f0; color: #c33d3d; }

        .button {
            display: inline-block;
            padding: 11px 16px;
            background: #2678d8;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 13px;
            margin-top: 10px;
        }

        .terminal {
            background: #14243a;
            color: white;
        }

        .terminal p { color: #c4d0df; font-size: 13px; }

        @media(max-width:950px) {
            .cards { grid-template-columns: repeat(2, 1fr); }
        }

        @media(max-width:650px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .logo { margin-bottom: 10px; }

            .menu {
                display: flex;
                flex-wrap: wrap;
            }

            .menu a { padding: 10px; }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .cards { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">ASISPRO</div>

    <nav class="menu">
        <a href="{{ route('dashboard') }}" class="selected">⌂ Dashboard</a>
        <a href="{{ route('employees.index') }}">♙ Colaboradores</a>
        <a href="{{ route('attendance.reports') }}">▦ Reportes</a>
        <a href="{{ route('attendance.terminal', ['token' => $company->terminal_token]) }}" target="_blank">◷ Terminal de asistencia</a>
    </nav>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Panel de administración</h1>
            <div class="company-name">{{ $company->name }}</div>
            <small>Resumen de asistencia del día</small>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="logout" type="submit">Cerrar sesión</button>
        </form>
    </div>

    <div class="cards">

        <div class="card blue">
            <small>Colaboradores activos</small>
            <h2>{{ $employees }}</h2>
        </div>

        <div class="card green">
            <small>Trabajando</small>
            <h2>{{ $working }}</h2>
        </div>

        <div class="card orange">
            <small>En descanso</small>
            <h2>{{ $onBreak }}</h2>
        </div>

        <div class="card red">
            <small>Ya salieron</small>
            <h2>{{ $finished }}</h2>
        </div>

    </div>

   
<div class="section">
    <h3>Asistencia diaria de colaboradores</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Colaborador</th>
                    <th>Número</th>
                    <th>Entrada</th>
                    <th>Inicio descanso</th>
                    <th>Regreso descanso</th>
                    <th>Salida</th>
                    <th>Horas trabajadas</th>
                </tr>
            </thead>

            <tbody>
                @forelse($dailyRecords as $daily)

                    <tr>
                        <td>
                            <strong>
                                {{ $daily['employee']->name }}
                                {{ $daily['employee']->last_name }}
                            </strong>
                        </td>

                        <td>
                            {{ $daily['employee']->employee_number }}
                        </td>

                        <td>
                            @if($daily['entry'])
                                {{ $daily['entry']->recorded_at->format('H:i:s') }}
                            @else
                                --
                            @endif
                        </td>

                        <td>
                            @forelse($daily['breaks'] as $break)
                                <div>
                                    {{ $break->recorded_at->format('H:i:s') }}
                                </div>
                            @empty
                                --
                            @endforelse
                        </td>

                        <td>
                            @forelse($daily['returns'] as $return)
                                <div>
                                    {{ $return->recorded_at->format('H:i:s') }}
                                </div>
                            @empty
                                --
                            @endforelse
                        </td>

                        <td>
                            @if($daily['exit'])
                                {{ $daily['exit']->recorded_at->format('H:i:s') }}
                            @else
                                --
                            @endif
                        </td>
                        <td>
                            @php
                                $hours = intdiv($daily['worked_minutes'], 60);
                                $minutes = $daily['worked_minutes'] % 60;
                            @endphp
                            {{ sprintf('%02d:%02d', $hours, $minutes) }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="7" style="text-align:center">
                            No hay asistencias registradas hoy.
                        </td>
                    </tr>

                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="section">
    <h3>Documentos legales y privacidad</h3>
    <p>Consulta los términos de uso y el aviso de privacidad aplicables al registro de asistencia.</p>

    @if($company->legal_terms_accepted_at)
        <p style="font-size:12px;color:#8290a3">
            Términos aceptados: {{ $company->legal_terms_accepted_at->format('d/m/Y H:i') }} · Versión {{ $company->legal_terms_version }}
        </p>
    @endif

    @if($company->privacy_notice_accepted_at)
        <p style="font-size:12px;color:#8290a3">
            Aviso de privacidad aceptado: {{ $company->privacy_notice_accepted_at->format('d/m/Y H:i') }} · Versión {{ $company->privacy_notice_version }}
        </p>
    @endif

    <a class="button" href="{{ route('legal.terms') }}" target="_blank">Términos de uso</a>
    <a class="button" href="{{ route('legal.privacy') }}" target="_blank">Aviso de privacidad</a>
</div>

</main>

</body>
</html>
