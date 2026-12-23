<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex">
    <title>Entrando a Máximo PH…</title>
    <link rel="icon" type="image/png" href="/img/logo_blanco.png">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: radial-gradient(120% 120% at 100% 0%, #12245c 0%, #060e26 60%); color: #e6ebf5; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .caja { width: 100%; max-width: 380px; padding: 32px 28px; border: 1px solid rgba(255, 255, 255, .1); border-radius: 18px; background: rgba(255, 255, 255, .05); text-align: center; box-shadow: 0 24px 60px rgba(0, 0, 0, .4); }
        .caja img { max-width: 150px; max-height: 56px; margin-bottom: 18px; }
        h1 { margin: 0 0 6px; font-size: 19px; color: #fff; }
        p { margin: 0; color: #9aa6bd; font-size: 14px; }
        .giro { width: 34px; height: 34px; margin: 20px auto 0; border: 3px solid rgba(12, 224, 255, .2); border-top-color: #0ce0ff; border-radius: 50%; animation: giro .8s linear infinite; }
        @keyframes giro { to { transform: rotate(360deg); } }
        @media (prefers-reduced-motion: reduce) { .giro { animation-duration: 3s; } }
        .error .giro { display: none; }
        .error h1 { color: #ff8a8a; }
        a.boton { display: none; margin-top: 20px; padding: 10px 18px; border-radius: 10px; background: #1d4ed8; color: #fff; font-weight: 600; text-decoration: none; }
        .error a.boton { display: inline-block; }
    </style>
</head>
<body>
    <main class="caja" id="caja" role="status" aria-live="polite">
        <img src="/img/logo_blanco.png" alt="Máximo PH">
        <h1 id="titulo">Entrando a Máximo PH…</h1>
        <p id="texto">Venimos de Portafolio ERP con tu misma cuenta.</p>
        <div class="giro" aria-hidden="true"></div>
        <a class="boton" href="/login">Iniciar sesión con contraseña</a>
    </main>
    <script>
        (function () {
            // El pase viene en el fragmento (#): no llega al servidor ni a otros sitios. Se borra de la barra de una vez
            var pase = decodeURIComponent(location.hash.slice(1));
            history.replaceState(null, '', location.pathname);

            function fallo(mensaje) {
                document.getElementById('caja').className = 'caja error';
                document.getElementById('titulo').textContent = 'No pudimos entrar';
                document.getElementById('texto').textContent = mensaje;
            }

            if (!pase) return fallo('El enlace está incompleto. Vuelve a abrir Máximo PH desde Portafolio ERP.');

            fetch('/entrar-erp', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ pase: pase }),
            }).then(function (r) {
                return r.json().catch(function () { return { success: false }; });
            }).then(function (res) {
                if (!res.success) return fallo(res.message || 'Inténtalo de nuevo desde Portafolio ERP.');
                // Lo mismo que guarda el inicio de sesión normal
                localStorage.setItem('token_db_portafolio', res.token_db_portafolio);
                localStorage.setItem('auth_token', res.token_type + ' ' + res.access_token);
                localStorage.setItem('empresa_nombre', res.empresa.razon_social);
                localStorage.setItem('notificacion_code', res.notificacion_code);
                localStorage.setItem('notificacion_code_general', res.notificacion_code_general);
                localStorage.setItem('fondo_sistema', res.fondo_sistema);
                localStorage.setItem('empresa_logo', res.empresa.logo);
                location.replace('/home');
            }).catch(function () {
                fallo('Sin conexión. Revisa tu internet e inténtalo de nuevo.');
            });
        })();
    </script>
</body>
</html>
