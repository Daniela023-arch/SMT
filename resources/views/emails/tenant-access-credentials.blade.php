<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tu acceso a MULTIVERSE</title>
</head>
<body style="margin:0;background:#f1f5f9;color:#0f172a;font-family:Arial,Helvetica,sans-serif">
    <div style="max-width:620px;margin:32px auto;padding:0 16px">
        <div style="overflow:hidden;border:1px solid #dbe3ef;border-radius:20px;background:#fff">
            <div style="padding:28px 32px;background:#1d4ed8;color:#fff">
                <p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:2px">MULTIVERSE</p>
                <h1 style="margin:0;font-size:24px">Tu espacio ya está preparado</h1>
            </div>
            <div style="padding:28px 32px">
                <p style="margin:0 0 16px;font-size:16px;line-height:1.6">Hola {{ $adminName }}, se aprobó el acceso inicial para <strong>{{ $tenantName }}</strong>.</p>
                <p style="margin:0 0 12px;font-size:14px;line-height:1.6">Usa estas credenciales para iniciar sesión:</p>
                <div style="margin:18px 0;padding:18px;border:1px solid #dbe3ef;border-radius:14px;background:#f8fafc">
                    <p style="margin:0 0 12px;font-size:14px"><strong>Correo:</strong> {{ $email }}</p>
                    <p style="margin:0;font-size:14px"><strong>Contraseña temporal:</strong> <span style="font-family:monospace">{{ $temporaryPassword }}</span></p>
                </div>
                <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#475569">Al entrar, el sistema te pedirá cambiar la contraseña temporal antes de continuar.</p>
                <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569">Después podrás personalizar el espacio y completar el pago del plan para activar el negocio.</p>
                <p style="margin:0 0 24px"><a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 20px;border-radius:10px;background:#1d4ed8;color:#fff;font-size:14px;font-weight:700;text-decoration:none">Iniciar sesión</a></p>
                <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b">Si no solicitaste este espacio, puedes ignorar este mensaje y contactar al equipo de MULTIVERSE.</p>
            </div>
        </div>
    </div>
</body>
</html>
