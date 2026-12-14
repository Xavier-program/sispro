
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Colaboradores | ASISPRO</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f3f6fb; color: #26364b; }
        .sidebar { position: fixed; width: 240px; height: 100vh; background: #14243a; padding: 25px 15px; color: white; }
        .logo { font-size: 27px; font-weight: bold; color: #55a4ff; padding: 10px; margin-bottom: 35px; }
        .menu a { display: block; padding: 14px; color: #c4d0df; text-decoration: none; border-radius: 8px; margin-bottom: 7px; font-size: 14px; }
        .menu a:hover, .menu .selected { background: #263c57; color: white; }
        .main { margin-left: 240px; padding: 30px; }
        .container { max-width: 1150px; margin: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 25px; flex-wrap: wrap; }
        .header p { color: #8290a3; font-size: 13px; }
        .card { background: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 4px 15px #00000008; }
        .button { display: inline-block; background: #2678d8; color: white; padding: 12px 17px; border: 0; border-radius: 7px; text-decoration: none; cursor: pointer; font-size: 13px; }
        .success { background: #e4f8ec; color: #137a46; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .pin { background: #14243a; color: white; padding: 18px; border-radius: 10px; margin-top: 12px; }
        .pin strong { font-size: 30px; letter-spacing: 8px; display: block; margin: 10px 0; }
        .pin small { color: #c4d0df; }
        table { width: 100%; border-collapse: collapse; min-width: 650px; }
        th, td { text-align: left; padding: 14px 10px; border-bottom: 1px solid #edf0f5; font-size: 13px; }
        th { color: #8290a3; }
        .active { color: #16834c; background: #e4f8ec; padding: 5px 9px; border-radius: 20px; font-size: 11px; }
        .inactive { color: #a15a20; background: #fff0dc; padding: 5px 9px; border-radius: 20px; font-size: 11px; }
        .action { color: #2678d8; text-decoration: none; margin-right: 10px; }
        .deactivate { color: #c33; border: 0; background: none; cursor: pointer; font-size: 12px; }
        .table-wrap { overflow-x: auto; }
        .pagination { margin-top: 20px; }
        @media(max-width:650px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .logo { margin-bottom: 10px; }
            .menu { display: flex; flex-wrap: wrap; }
            .menu a { padding: 10px; }
            .main { margin-left: 0; padding: 18px; }
            .card { padding: 15px; }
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
        <div>
            <h1>Colaboradores</h1>
            <p>Administra el personal de tu empresa.</p>
        </div>

        <a class="button" href="{{ route('employees.create') }}">
            + Registrar colaborador
        </a>
    </div>

    @if(session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if(session('generated_pin'))
        <div class="card">
            <h3>¡Colaborador registrado!</h3>
            <p>Entrega este PIN al colaborador. Solo se mostrará en esta ocasión.</p>
            <div class="pin">
                <small>PIN DE ACCESO</small>
                <strong>{{ session('generated_pin') }}</strong>
                <small>Guárdalo de forma segura. No se puede recuperar desde la base de datos.</small>
            </div>
        </div>
    @endif

    <div class="card">
        <h3>Personal registrado</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Nombre completo</th>
                        <th>Departamento</th>
                        <th>Puesto</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $employee)
                        <tr>
                            <td>{{ $employee->employee_number }}</td>
                            <td>{{ $employee->name }} {{ $employee->last_name }}</td>
                            <td>{{ $employee->department ?? 'No asignado' }}</td>
                            <td>{{ $employee->position ?? 'No asignado' }}</td>
                            <td>
                                @if($employee->active)
                                    <span class="active">Activo</span>
                                @else
                                    <span class="inactive">Inactivo</span>
                                @endif
                            </td>
                            <td>
                                <a class="action" href="{{ route('employees.edit', $employee) }}">Editar</a>

                                @if($employee->active)
                                    <form method="POST" action="{{ route('employees.destroy', $employee) }}" style="display:inline"
                                        onsubmit="return confirm('¿Deseas desactivar este colaborador?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="deactivate" type="submit">Desactivar</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('employees.reactivate', $employee) }}" style="display:inline"
                                        onsubmit="return confirm('¿Deseas reactivar este colaborador sin cambiar su PIN?')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="action" type="submit" style="border:0;background:none;cursor:pointer">Reactivar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:30px;color:#8290a3">
                                Todavía no tienes colaboradores registrados.
                                ¡Registra el primero!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $employees->links() }}
        </div>
    </div>

    <div class="card">
        <h3>Terminal de asistencia pública</h3>
        <p>Abre esta dirección en una tablet o teléfono. Los colaboradores no necesitan iniciar sesión.</p>
        <a class="button" href="{{ route('attendance.terminal', ['token' => Auth::user()->company->terminal_token]) }}" target="_blank">Abrir terminal</a>
        <p style="word-break:break-all;color:#8290a3;font-size:12px;margin-top:12px">
            {{ url()->route('attendance.terminal', ['token' => Auth::user()->company->terminal_token], true) }}
        </p>
    </div>

</div>
</main>
</body>
</html>
