<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Próxima renovación</title></head>
<body style="margin:0;background:#f1f5f9;color:#0f172a;font-family:Arial,Helvetica,sans-serif">
<div style="max-width:620px;margin:32px auto;padding:0 16px"><div style="overflow:hidden;border:1px solid #dbeafe;border-radius:20px;background:#fff">
<div style="padding:28px 32px;background:#1d4ed8;color:white"><p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:2px">MULTIVERSE</p><h1 style="margin:0;font-size:24px">Próxima renovación</h1></div>
<div style="padding:28px 32px;font-size:15px;line-height:1.6"><p>Hola, equipo de <strong>{{ $negocio }}</strong>:</p>
<p>Tu suscripción <strong>{{ $plan }}</strong> tiene una renovación automática {{ $periodicidad }} programada por PayPal para el <strong>{{ $fechaCobro }}</strong> (hora del centro de México).</p>
<p>Consulta el importe y los detalles del próximo cargo en tu cuenta de PayPal. Los cambios de precio pueden tener fechas de aplicación distintas para cada suscripción.</p>
<p>Si deseas detener las siguientes renovaciones, puedes cancelarlas desde tu cuenta de MULTIVERSE. El tiempo que ya pagaste permanecerá disponible hasta el fin del periodo.</p>
<p><a href="{{ $urlSuscripcion }}" style="display:inline-block;padding:12px 20px;border-radius:10px;background:#1d4ed8;color:white;font-weight:bold;text-decoration:none">Administrar mi suscripción</a></p>
<p>Para cualquier duda, escríbenos a <a href="mailto:{{ $correoContacto }}">{{ $correoContacto }}</a>.</p>
</div></div></div></body></html>
