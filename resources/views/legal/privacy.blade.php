<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aviso de privacidad | ASISPRO</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f6fb; color: #26364b; font-family: Arial, sans-serif; }
        main { max-width: 850px; margin: 40px auto; background: white; border-radius: 12px; padding: 30px; }
        h1 { margin-top: 0; color: #2678d8; }
        h2 { font-size: 17px; margin-top: 24px; }
        p, li { line-height: 1.65; font-size: 14px; }
        .updated { color: #8290a3; font-size: 12px; }
        a { color: #2678d8; }
        @media(max-width:650px) { main { margin: 0; border-radius: 0; padding: 22px 16px; } }
    </style>
</head>
<body>
<main>
    <h1>Aviso de privacidad</h1>
    <p class="updated">Versión 1.0 · Última actualización: 13 de diciembre de 2026</p>

    <h2>Responsable y finalidad</h2>
    <p>ASISPRO procesa datos de cuenta empresarial y registro laboral para identificar colaboradores, registrar entradas, descansos y salidas, elaborar reportes y administrar pagos de la empresa contratante.</p>

    <h2>Datos tratados</h2>
    <ul>
        <li>Datos de identificación de empresa y propietario.</li>
        <li>Nombre, número de empleado, puesto, departamento y horarios de colaboradores.</li>
        <li>Fecha y hora de movimientos de asistencia.</li>
        <li>Datos de facturación, vencimientos y pagos.</li>
        <li>Datos técnicos necesarios para seguridad, sesiones y registros de uso.</li>
    </ul>

    <h2>Uso y conservación</h2>
    <p>Los datos se utilizan exclusivamente para operación del control de asistencia, administración, soporte y cumplimiento de obligaciones aplicables. La información histórica se conserva mientras exista una necesidad operativa, contractual o legal, salvo que la legislación exija otro periodo.</p>

    <h2>Acceso y comunicación</h2>
    <p>Los datos empresariales serán accesibles al propietario autorizado y al superadministrador del servicio para soporte. No se comercializa esta información. Puede compartirse con asesores o autoridades cuando exista fundamento legal o autorización aplicable.</p>

    <h2>Responsabilidad del empleador</h2>
    <p>La empresa propietaria debe informar a sus colaboradores sobre el uso de estos datos y conservar permisos internos conforme a su marco laboral y de privacidad aplicable.</p>

    <h2>Derechos</h2>
    <p>El responsable empresarial debe atender solicitudes de acceso, rectificación o eliminación cuando proceda. Los datos necesarios para evidencia laboral o obligación fiscal pueden conservarse por el periodo legal correspondiente.</p>

    <h2>Seguridad</h2>
    <p>ASISPRO utiliza controles técnicos y organizativos razonables, incluyendo contraseñas cifradas, sesiones protegidas y separación de datos por empresa. Ningún sistema ofrece seguridad absoluta.</p>

    <p><a href="{{ route('company.register') }}">Volver al registro</a></p>
</main>
</body>
</html>
