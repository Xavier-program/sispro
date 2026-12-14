<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Empresas | ASISPRO Superadministración</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f3f6fb; color: #26364b; }
        .sidebar { position: fixed; width: 240px; height: 100vh; background: #14243a; padding: 25px 15px; color: white; }
        .logo { font-size: 27px; font-weight: bold; color: #55a4ff; padding: 10px; }
        .subtitle { color: #c4d0df; font-size: 11px; padding: 0 10px 25px; }
        .menu a { display: block; padding: 14px; color: #c4d0df; text-decoration: none; border-radius: 8px; margin-bottom: 7px; font-size: 14px; }
        .menu a.selected { background: #263c57; color: white; }
        .main { margin-left: 240px; padding: 30px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 24px; }
        .topbar h1 { margin: 0; }
        .logout { border: 0; background: #fff0f0; color: #c33d3d; padding: 10px 14px; border-radius: 7px; cursor: pointer; }
        .grid { display: grid; grid-template-columns: 390px 1fr; gap: 20px; }
        .section { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 4px 15px #00000008; }
        .section h2 { margin-top: 0; font-size: 18px; }
        .field { margin-bottom: 12px; }
        .field label { display: block; font-size: 12px; font-weight: bold; margin-bottom: 6px; }
        .field input { width: 100%; height: 42px; border: 1px solid #dce3ed; border-radius: 7px; padding: 8px 58px 8px 10px; }
        .button { border: 0; border-radius: 7px; padding: 11px 16px; background: #2678d8; color: white; cursor: pointer; }
        .success { background: #e4f8ec; color: #137a46; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .error { background: #fff0f0; color: #c33d3d; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 620px; }
        th, td { text-align: left; padding: 12px 9px; border-bottom: 1px solid #edf0f5; font-size: 12px; }
        th { color: #8290a3; }
        .active { color: #137a46; background: #e4f8ec; padding: 5px 8px; border-radius: 20px; }
        .inactive { color: #a15a20; background: #fff0dc; padding: 5px 8px; border-radius: 20px; }
        .toggle { border: 0; background: #edf4ff; color: #2678d8; padding: 7px 9px; border-radius: 6px; cursor: pointer; }
        .password-toggle { position:absolute; right:8px; top:50%; transform:translateY(-50%); border:0; background:transparent; color:#2678d8; font-size:12px; font-weight:bold; cursor:pointer; z-index:2; }
        @media(max-width:950px) { .grid { grid-template-columns: 1fr; } }
        @media(max-width:650px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .menu { display: flex; flex-wrap: wrap; }
            .menu a { padding: 10px; }
            .main { margin-left: 0; padding: 18px; }
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="logo">ASISPRO</div>
    <div class="subtitle">SUPERADMINISTRACIÓN</div>
    <nav class="menu">
        <a class="selected" href="{{ route('superadmin.companies.index') }}">Empresas</a>
    </nav>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <h1>Administración de empresas</h1>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="logout" type="submit">Cerrar sesión</button>
        </form>
    </div>

    @if(session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="error">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid">
        <section class="section">
            <h2>Crear empresa</h2>
            <form method="POST" action="{{ route('superadmin.companies.store') }}">
                @csrf
                <div class="field"><label>Nombre comercial *</label><input name="company_name" value="{{ old('company_name') }}" required></div>
                <div class="field"><label>Razón social</label><input name="legal_name" value="{{ old('legal_name') }}"></div>
                <div class="field"><label>RFC</label><input name="rfc" maxlength="13" value="{{ old('rfc') }}"></div>
                <div class="field"><label>Teléfono</label><input name="phone" value="{{ old('phone') }}"></div>
                <div class="field"><label>Correo empresarial</label><input type="email" name="company_email" value="{{ old('company_email') }}"></div>
                <div class="field"><label>Dirección</label><input name="address" value="{{ old('address') }}"></div>
                <div class="field"><label>Cuota mensual</label><input type="number" step="0.01" min="0" name="monthly_fee" value="{{ old('monthly_fee') }}" placeholder="Ej. 500.00"></div>
                <div class="field"><label>Primer fecha de pago</label><input type="date" name="next_payment_date" value="{{ old('next_payment_date') }}"></div>

                <h2 style="margin-top:20px">Propietario</h2>
                <div class="field"><label>Nombre completo *</label><input name="owner_name" value="{{ old('owner_name') }}" required></div>
                <div class="field"><label>Correo de acceso *</label><input type="email" name="email" value="{{ old('email') }}" required></div>
                <div class="field"><label>Contraseña *</label><div style="position:relative"><input type="password" id="superadmin-password" name="password" minlength="8" required><button type="button" class="password-toggle" data-target="superadmin-password" aria-label="Mostrar contraseña">Ver</button></div></div>
                <div class="field"><label>Confirmar contraseña *</label><div style="position:relative"><input type="password" id="superadmin-password-confirmation" name="password_confirmation" minlength="8" required><button type="button" class="password-toggle" data-target="superadmin-password-confirmation" aria-label="Mostrar contraseña">Ver</button></div></div>
                <button class="button" type="submit">Crear empresa y propietario</button>
            </form>
        </section>

        <section class="section">
            <h2>Empresas registradas</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Empresa</th>
                            <th>Propietarios</th>
                            <th>Colaboradores</th>
                            <th>Creación</th>
                            <th>Próximo pago</th>
                            <th>Último pago</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companies as $company)
                            <tr>
                                <td><strong>{{ $company->name }}</strong><br><small>{{ $company->email ?: 'Sin correo' }}</small></td>
                                <td>{{ $company->users_count }}</td>
                                <td>{{ $company->employees_count }}</td>
                                <td>{{ $company->created_at?->format('d/m/Y') }}</td>
                                <td>
                                    {{ $company->next_payment_date?->format('d/m/Y') ?? 'Sin definir' }}
                                    @if($company->monthly_fee)
                                        <br><small>Cuota: ${{ number_format($company->monthly_fee, 2) }}</small>
                                    @endif
                                </td>
                                <td>{{ $company->last_payment_date?->format('d/m/Y') ?? 'Sin pagos' }}</td>
                                <td>
                                    @if(!$company->next_payment_date)
                                        <span class="inactive">Sin fecha</span>
                                    @elseif($company->next_payment_date->lt(today()))
                                        <span class="inactive">Vencida</span>
                                    @elseif($company->next_payment_date->lte(today()->addDays(7)))
                                        <span class="active">Por vencer</span>
                                    @else
                                        <span class="active">Al día</span>
                                    @endif
                                    <br><small>{{ $company->active ? 'Activa' : 'Inactiva' }}</small>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('superadmin.companies.toggle', $company) }}" style="margin-bottom:6px">
                                        @csrf
                                        @method('PATCH')
                                        <button class="toggle" type="submit">{{ $company->active ? 'Desactivar' : 'Activar' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('superadmin.companies.billing', $company) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="date" name="next_payment_date" value="{{ $company->next_payment_date?->format('Y-m-d') }}" required style="width:130px;height:34px;border:1px solid #dce3ed;border-radius:6px;padding:5px">
                                        <input type="number" step="0.01" min="0" name="monthly_fee" value="{{ $company->monthly_fee }}" placeholder="Cuota" style="width:90px;height:34px;border:1px solid #dce3ed;border-radius:6px;padding:5px;margin-top:5px">
                                        <button class="toggle" type="submit" style="margin-top:5px">Guardar cobro</button>
                                    </form>
                                    <form method="POST" action="{{ route('superadmin.companies.payments.store', $company) }}" style="margin-top:8px">
                                        @csrf
                                        <input type="hidden" name="paid_for_month" value="{{ $company->next_payment_date?->format('Y-m-01') ?? now()->format('Y-m-01') }}">
                                        <input type="hidden" name="payment_date" value="{{ now()->format('Y-m-d') }}">
                                        <input type="hidden" name="amount" value="{{ $company->monthly_fee ?? 0 }}">
                                        <button class="button" type="submit" style="padding:7px 9px;font-size:11px">Registrar pago</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" style="text-align:center;color:#8290a3">No hay empresas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $companies->links() }}
        </section>
    </div>
</main>
<script>
    document.querySelectorAll('.password-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            this.textContent = showing ? 'Ver' : 'Ocultar';
            this.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');
            input.focus();
        });
    });
</script>
</body>
</html>
