<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar empresa | ASISPRO</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f3f6fb; color: #26364b; }
        .sidebar { position: fixed; width: 240px; height: 100vh; background: #14243a; padding: 25px 15px; color: white; }
        .logo { font-size: 27px; font-weight: bold; color: #55a4ff; padding: 10px; }
        .subtitle { color: #c4d0df; font-size: 11px; padding: 0 10px 25px; }
        .menu a { display: block; padding: 14px; color: #c4d0df; text-decoration: none; border-radius: 8px; font-size: 14px; }
        .menu a.selected { background: #263c57; color: white; }
        .main { margin-left: 240px; padding: 30px; }
        .card { max-width: 760px; background: white; border-radius: 12px; padding: 24px; box-shadow: 0 4px 15px #00000008; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 5px; }
        .header p { margin: 0; color: #8290a3; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .field { margin-bottom: 12px; }
        .field.full { grid-column: 1 / -1; }
        .field label { display: block; font-size: 12px; font-weight: bold; margin-bottom: 6px; }
        .field input { width: 100%; height: 42px; border: 1px solid #dce3ed; border-radius: 7px; padding: 8px 58px 8px 10px; }
        .section-title { grid-column: 1 / -1; margin: 8px 0 2px; padding-bottom: 8px; border-bottom: 1px solid #edf0f5; font-size: 14px; }
        .active-field { display: flex; align-items: center; gap: 8px; }
        .active-field input { width: auto; height: auto; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 18px; }
        .button { border: 0; border-radius: 7px; padding: 11px 16px; background: #2678d8; color: white; text-decoration: none; cursor: pointer; }
        .button.secondary { background: #e9eef5; color: #26364b; }
        .error { background: #fff0f0; color: #c33d3d; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .password-wrap { position: relative; }
        .password-toggle { position:absolute; right:8px; top:50%; transform:translateY(-50%); border:0; background:transparent; color:#2678d8; font-size:12px; font-weight:bold; cursor:pointer; }
        @media(max-width:650px) {
            .sidebar { position: relative; width: 100%; height: auto; }
            .menu { display: flex; }
            .menu a { padding: 10px; }
            .main { margin-left: 0; padding: 18px; }
            .grid { grid-template-columns: 1fr; }
            .field.full, .section-title { grid-column: auto; }
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="logo">ASISPRO</div>
    <div class="subtitle">SUPERADMINISTRACIÓN</div>
    <nav class="menu"><a class="selected" href="{{ route('superadmin.companies.index') }}">Empresas</a></nav>
</aside>

<main class="main">
    <div class="card">
        <div class="header">
            <div>
                <h1>Editar empresa</h1>
                <p>Datos fiscales, acceso del propietario y facturación.</p>
            </div>
        </div>

        @if($errors->any())
            <div class="error">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.companies.update', $company) }}">
            @csrf
            @method('PUT')

            <div class="grid">
                <div class="section-title"><strong>Información de la empresa</strong></div>

                <div class="field"><label>Nombre comercial *</label><input name="company_name" value="{{ old('company_name', $company->name) }}" required></div>
                <div class="field"><label>Razón social</label><input name="legal_name" value="{{ old('legal_name', $company->legal_name) }}"></div>
                <div class="field"><label>RFC</label><input name="rfc" maxlength="13" value="{{ old('rfc', $company->rfc) }}"></div>
                <div class="field"><label>Teléfono</label><input name="phone" value="{{ old('phone', $company->phone) }}"></div>
                <div class="field"><label>Correo empresarial</label><input type="email" name="company_email" value="{{ old('company_email', $company->email) }}"></div>
                <div class="field"><label>Primera próxima fecha de pago</label><input type="date" name="next_payment_date" value="{{ old('next_payment_date', $company->next_payment_date?->format('Y-m-d')) }}"></div>
                <div class="field full"><label>Dirección</label><input name="address" value="{{ old('address', $company->address) }}"></div>
                <div class="field full active-field"><input type="checkbox" name="active" value="1" {{ old('active', $company->active) ? 'checked' : '' }}><label style="margin:0">Empresa activa</label></div>

                <div class="section-title"><strong>Propietario y acceso</strong></div>

                <div class="field"><label>Nombre del propietario *</label><input name="owner_name" value="{{ old('owner_name', $owner?->name) }}" required></div>
                <div class="field"><label>Correo de acceso *</label><input type="email" name="email" value="{{ old('email', $owner?->email) }}" required></div>
                <div class="field password-wrap"><label>Nueva contraseña</label><input type="password" id="owner-password" name="password" minlength="8" placeholder="Dejar vacío para conservar"><button type="button" class="password-toggle" data-target="owner-password">Ver</button></div>
                <div class="field password-wrap"><label>Confirmar contraseña</label><input type="password" id="owner-password-confirmation" name="password_confirmation" minlength="8" placeholder="Solo si cambiará"><button type="button" class="password-toggle" data-target="owner-password-confirmation">Ver</button></div>
            </div>

            <div class="actions">
                <button class="button" type="submit">Guardar cambios</button>
                <a class="button secondary" href="{{ route('superadmin.companies.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
</main>
<script>
    document.querySelectorAll('.password-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            this.textContent = showing ? 'Ver' : 'Ocultar';
            input.focus();
        });
    });
</script>
</body>
</html>
