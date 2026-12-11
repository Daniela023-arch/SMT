<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Actualización de tu plan</title></head>
<body style="margin:0;background:#f1f5f9;color:#0f172a;font-family:Arial,Helvetica,sans-serif">
<div style="max-width:620px;margin:32px auto;padding:0 16px"><div style="overflow:hidden;border:1px solid #dbe3ef;border-radius:20px;background:#fff">
<div style="padding:28px 32px;background:#1d4ed8;color:#fff"><p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:2px">MULTIVERSE</p><h1 style="margin:0;font-size:24px">Actualización de tu plan</h1></div>
<div style="padding:28px 32px;font-size:15px;line-height:1.6"><p>Hola, equipo de <strong>{{ $tenantName }}</strong>:</p>
<p>Te informamos que el precio del plan <strong>{{ $planName }}</strong> se ha actualizado a <strong>${{ number_format((float) $newPrice, 2) }} {{ $currency }}</strong> por periodo {{ $periodicity }}.</p>
@if($paidUntil)<p>La vigencia actual registrada se mantiene hasta el <strong>{{ $paidUntil }}</strong>.</p>@endif
<p>El cambio se aplicará conforme a las condiciones y los plazos de aviso de PayPal. Revisa el correo de PayPal para conocer el detalle de tu próximo cobro.</p>
<p>Si deseas cancelar o solicitar otro plan, puedes comunicarte con nosotros antes de tu siguiente renovación. También puedes gestionar tu suscripción desde tu cuenta PayPal.</p>
<p><a href="{{ $contactUrl }}" style="display:inline-block;padding:12px 20px;border-radius:10px;background:#1d4ed8;color:white;font-weight:bold;text-decoration:none">Contactar a MULTIVERSE</a></p>
</div></div></div></body></html>
