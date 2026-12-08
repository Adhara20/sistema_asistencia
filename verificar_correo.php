<?php
declare(strict_types=1);

/**
 * Endpoint público del enlace enviado por correo.
 * Instalar este archivo en la raíz del proyecto, al mismo nivel que vendor/ y .env.
 */

$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('No se encontró Composer autoload.');
}
require_once $autoload;

try {
    // Lee el .env del proyecto. safeLoad no falla si otro bootstrap ya lo cargó.
    if (class_exists(Dotenv\Dotenv::class)) {
        Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
    }

    $host = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
    $name = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: '';
    $user = $_ENV['DB_USER'] ?? getenv('DB_USER') ?: '';
    $pass = $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '';
    $port = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '';

    if ($name === '' || $user === '') {
        throw new RuntimeException('Faltan DB_NAME o DB_USER en .env.');
    }

    $dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4';
    if ($port !== '') {
        $dsn .= ';port=' . (int) $port;
    }

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    require_once __DIR__ . '/app/models/Usuarios.php';
    $usuarios = new Usuarios($pdo);

    $token = (string) ($_GET['token'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        http_response_code(400);
        $ok = false;
        $mensaje = 'El enlace de verificación no es válido.';
    } else {
        $ok = $usuarios->completarVerificacionCorreo(hash('sha256', $token));
        $mensaje = $ok
            ? 'Tu correo quedó verificado. Ya puedes iniciar sesión.'
            : 'El enlace expiró, ya fue utilizado o no corresponde a una cuenta activa.';
        if (!$ok) {
            http_response_code(400);
        }
    }
} catch (Throwable $e) {
    error_log('Error verificando correo: ' . $e->getMessage());
    http_response_code(500);
    $ok = false;
    $mensaje = 'No fue posible completar la verificación. Inténtalo más tarde o contacta al administrador.';
}

$color = $ok ? '#15803d' : '#b91c1c';
$mensajeSeguro = htmlspecialchars($mensaje, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificación de correo - Sistema de Asistencia</title>
</head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827">
    <main style="max-width:560px;margin:10vh auto;padding:32px;background:#fff;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.08)">
        <h1 style="margin-top:0">Verificación de correo</h1>
        <p style="color:<?= $color ?>;font-weight:700"><?= $mensajeSeguro ?></p>
        <p>Ya puedes cerrar esta página y regresar al Sistema de Asistencia.</p>
    </main>
</body>
</html>
