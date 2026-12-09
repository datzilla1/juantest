<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restablecer contraseña · JuaneiroTV</title>
</head>
<body style="margin:0;background:#050505;color:#e8edf0;font-family:Arial,Helvetica,sans-serif;">
    <div style="padding:34px 16px;background:#050505;">
        <div style="max-width:620px;margin:0 auto;">
            <div style="padding:24px 28px;border:1px solid #292929;border-radius:14px 14px 0 0;background:#0b0b0b;text-align:center;">
                <div style="display:inline-block;padding:9px 14px;border:1px solid #d5a83d;border-radius:8px;color:#22d3ee;font-size:15px;font-weight:800;letter-spacing:2px;">JUANEIRO<span style="color:#d5a83d;">TV</span></div>
                <p style="margin:14px 0 0;color:#8d969c;font-size:12px;letter-spacing:2px;text-transform:uppercase;">Seguridad de tu cuenta</p>
            </div>
            <div style="padding:38px 34px;border:1px solid #292929;border-top:0;border-radius:0 0 14px 14px;background:#111;">
                <p style="margin:0;color:#22d3ee;font-size:12px;font-weight:800;letter-spacing:2px;text-transform:uppercase;">Recuperar acceso</p>
                <h1 style="margin:12px 0 0;color:#f5f5f5;font-size:28px;line-height:1.2;">Restablece tu contraseña</h1>
                <p style="margin:20px 0 0;color:#aab4ba;font-size:16px;line-height:1.7;">Hola{{ isset($user->name) ? ' '.$user->name : '' }}, recibimos una solicitud para cambiar la contraseña de tu cuenta en JuaneiroTV.</p>
                <div style="margin:30px 0;text-align:center;"><a href="{{ $url }}" style="display:inline-block;padding:14px 24px;border-radius:8px;background:#22d3ee;color:#062532;font-size:14px;font-weight:800;text-decoration:none;">Restablecer contraseña</a></div>
                <p style="margin:0;color:#aab4ba;font-size:14px;line-height:1.7;">Este enlace estará disponible durante <strong style="color:#f2cc63;">60 minutos</strong> y solo puede utilizarse una vez.</p>
                <div style="margin:26px 0 0;padding:16px;border-left:3px solid #d5a83d;background:#191611;color:#c2b9a1;font-size:13px;line-height:1.6;">Si no solicitaste este cambio, puedes ignorar este correo. Tu contraseña actual seguirá protegida.</div>
                <p style="margin:30px 0 0;color:#747e84;font-size:12px;line-height:1.6;">Si el botón no funciona, copia este enlace en tu navegador:<br><a href="{{ $url }}" style="color:#22d3ee;word-break:break-all;">{{ $url }}</a></p>
            </div>
            <p style="margin:18px 0 0;color:#60686d;font-size:11px;text-align:center;">Mensaje automático de JuaneiroTV · Torneos 1v1</p>
        </div>
    </div>
</body>
</html>
