
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar empresa | ASISPRO</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #f2f5fa;
            min-height: 100vh;
            padding: 35px 15px;
            color: #26364b;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .brand-icon {
            display: inline-grid;
            place-items: center;
            background: #2678d8;
            color: white;
            width: 52px;
            height: 52px;
            border-radius: 14px;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .brand h1 {
            font-size: 27px;
            letter-spacing: 1px;
            color: #14243a;
        }

        .brand p {
            color: #8290a3;
            font-size: 13px;
            margin-top: 5px;
        }

        .form-card {
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 8px 35px rgba(30,50,80,.07);
        }

        .form-title {
            margin-bottom: 27px;
        }

        .form-title h2 {
            font-size: 23px;
            margin-bottom: 7px;
        }

        .form-title p {
            color: #8793a4;
            font-size: 13px;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
            margin: 28px 0 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf0f5;
        }

        .section-number {
            background: #e8f1ff;
            color: #2678d8;
            width: 29px;
            height: 29px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            font-weight: bold;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 17px;
        }

        .field {
            margin-bottom: 3px;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input, textarea {
            width: 100%;
            border: 1px solid #dfe5ed;
            border-radius: 8px;
            padding: 12px 13px;
            font-size: 13px;
            outline: none;
            background: white;
        }

        input[type="password"] {
            padding-right: 58px;
        }

        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #2678d8;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            z-index: 2;
        }

        input:focus, textarea:focus {
            border-color: #2678d8;
            box-shadow: 0 0 0 3px rgba(38,120,216,.09);
        }

        textarea {
            resize: vertical;
            min-height: 75px;
        }

        .required {
            color: #e14b4b;
        }

        .error {
            color: #dc4141;
            font-size: 11px;
            margin-top: 5px;
        }

        .error-box {
            background: #fff0f0;
            border: 1px solid #ffcaca;
            color: #a92e2e;
            border-radius: 8px;
            padding: 13px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .submit {
            width: 100%;
            border: none;
            border-radius: 9px;
            background: #2678d8;
            color: white;
            padding: 15px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 27px;
        }

        .submit:hover {
            background: #1b64b9;
        }

        .login {
            text-align: center;
            color: #8290a3;
            font-size: 12px;
            margin-top: 22px;
        }

        .login a {
            color: #2678d8;
            text-decoration: none;
            font-weight: 600;
        }

        @media(max-width: 600px) {
            .form-card {
                padding: 22px 17px;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .field.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="brand">
        <div class="brand-icon">◷</div>
        <h1>ASISPRO</h1>
        <p>Control inteligente de asistencia laboral</p>
    </div>

    <div class="form-card">

        <div class="form-title">
            <h2>Registra tu empresa</h2>
            <p>Crea tu cuenta y comienza a administrar a tus colaboradores.</p>
        </div>

        @if ($errors->any())
            <div class="error-box">
                <strong>Revisa los siguientes datos:</strong>
                <ul style="padding-left:20px; margin-top:8px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('company.register.store') }}">
            @csrf

            <div class="section-title">
                <span class="section-number">1</span>
                Datos de la empresa
            </div>

            <div class="grid">

                <div class="field">
                    <label>Nombre comercial <span class="required">*</span></label>
                    <input type="text" name="company_name"
                        value="{{ old('company_name') }}"
                        placeholder="Ej. Comercial del Sur" required>
                </div>

                <div class="field">
                    <label>Razón social</label>
                    <input type="text" name="legal_name"
                        value="{{ old('legal_name') }}"
                        placeholder="Nombre legal de la empresa">
                </div>

                <div class="field">
                    <label>RFC</label>
                    <input type="text" name="rfc"
                        value="{{ old('rfc') }}"
                        maxlength="13" placeholder="RFC de la empresa">
                </div>

                <div class="field">
                    <label>Teléfono</label>
                    <input type="tel" name="phone"
                        value="{{ old('phone') }}"
                        placeholder="Número de contacto">
                </div>

                <div class="field">
                    <label>Correo empresarial</label>
                    <input type="email" name="company_email"
                        value="{{ old('company_email') }}"
                        placeholder="empresa@correo.com">
                </div>

                <div class="field full">
                    <label>Dirección</label>
                    <textarea name="address"
                        placeholder="Dirección de la empresa">{{ old('address') }}</textarea>
                </div>

            </div>

            <div class="section-title">
                <span class="section-number">2</span>
                Datos del propietario o jefe
            </div>

            <div class="grid">

                <div class="field full">
                    <label>Nombre completo <span class="required">*</span></label>
                    <input type="text" name="owner_name"
                        value="{{ old('owner_name') }}"
                        placeholder="Nombre del responsable" required>
                </div>

                <div class="field full">
                    <label>Correo de acceso <span class="required">*</span></label>
                    <input type="email" name="email"
                        value="{{ old('email') }}"
                        placeholder="jefe@correo.com" required>
                </div>

                <div class="field">
                    <label>Contraseña <span class="required">*</span></label>
                    <div style="position:relative">
                        <input type="password" name="password" id="company-password"
                            placeholder="Mínimo 8 caracteres" required>
                        <button type="button" class="password-toggle" data-target="company-password" aria-label="Mostrar contraseña">Ver</button>
                    </div>
                </div>

                <div class="field">
                    <label>Confirmar contraseña <span class="required">*</span></label>
                    <div style="position:relative">
                        <input type="password" name="password_confirmation" id="company-password-confirmation"
                            placeholder="Repite tu contraseña" required>
                        <button type="button" class="password-toggle" data-target="company-password-confirmation" aria-label="Mostrar contraseña">Ver</button>
                    </div>
                </div>

            </div>

            <div style="margin-top:20px;padding:14px;border:1px solid #dfe5ed;border-radius:8px;font-size:12px;line-height:1.55">
                <label style="display:flex;gap:8px;align-items:flex-start;font-weight:normal">
                    <input type="checkbox" name="accept_terms" value="1" required {{ old('accept_terms') ? 'checked' : '' }} style="width:auto;margin-top:3px">
                    <span>He leído y acepto los <a href="{{ route('legal.terms') }}" target="_blank">Términos de uso</a>.</span>
                </label>
                <label style="display:flex;gap:8px;align-items:flex-start;font-weight:normal;margin-top:10px">
                    <input type="checkbox" name="accept_privacy" value="1" required {{ old('accept_privacy') ? 'checked' : '' }} style="width:auto;margin-top:3px">
                    <span>He leído y acepto el <a href="{{ route('legal.privacy') }}" target="_blank">Aviso de privacidad</a>.</span>
                </label>
            </div>

            <button type="submit" class="submit">
                CREAR MI CUENTA EMPRESARIAL
            </button>

        </form>

        <div class="login">
            ¿Ya tienes una cuenta?
            <a href="{{ route('login') }}">Iniciar sesión</a>
        </div>

    </div>

</div>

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
