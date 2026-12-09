<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Servicio SMTP para el envío de enlaces de verificación.
 * Requiere: composer require phpmailer/phpmailer
 */
class Correo
{
    /**
     * Envía el enlace de verificación al correo del empleado o administrador.
     * El token sin hash solo se envía por correo; en MySQL se guarda su hash.
     */
    public function enviarVerificacion(
        string $destinatario,
        string $nombre,
        string $token
    ): void {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('No se encontró vendor/autoload.php. Ejecuta Composer.');
        }
        require_once $autoload;

        $host       = $this->env('MAIL_HOST');
        $port       = (int) $this->env('MAIL_PORT', '587');
        $username   = $this->env('MAIL_USERNAME');
        $password   = str_replace(' ', '', $this->env('MAIL_PASSWORD'));
        $encryption = strtolower($this->env('MAIL_ENCRYPTION', 'tls'));
        $from       = $this->env('MAIL_FROM_ADDRESS', $username);
        $fromName   = $this->env('MAIL_FROM_NAME', 'Sistema de Asistencia');
        $appUrl     = rtrim($this->env('APP_URL'), '/');

        if ($host === '' || $username === '' || $password === '' || $from === '' || $appUrl === '') {
            throw new RuntimeException('Falta configurar MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS o APP_URL en .env.');
        }

        if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo destinatario no es válido.');
        }

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            throw new InvalidArgumentException('El token de verificación no tiene el formato esperado.');
        }

        // Este archivo se instala en la raíz del proyecto, junto a index.php.
        $url = $appUrl . '/verificar_correo.php?token=' . rawurlencode($token);
        $nombreSeguro = htmlspecialchars($nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlSeguro = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = $port;
        $mail->CharSet = 'UTF-8';

        if ($encryption === 'ssl' || $encryption === 'smtps') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom($from, $fromName);
        $mail->addAddress($destinatario, $nombre);
        $mail->isHTML(true);
        $mail->Subject = 'Verifica tu correo - Sistema de Asistencia';
        $mail->Body = <<<HTML
<!doctype html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="font-family:Arial,sans-serif;color:#222;line-height:1.5">
    <h2>Verificación de correo electrónico</h2>
    <p>Hola {$nombreSeguro},</p>
    <p>Se registró una cuenta para ti en el Sistema de Asistencia.</p>
    <p>Para confirmar que tienes acceso a esta dirección de correo, abre el siguiente enlace:</p>
    <p><a href="{$urlSeguro}" style="display:inline-block;padding:12px 18px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px">Verificar mi correo</a></p>
    <p>Este enlace vence en 24 horas y solo puede utilizarse una vez.</p>
    <p>Si no esperabas este mensaje, puedes ignorarlo.</p>
    <p> Sistema de Asistencia</p>
</body>
</html>
HTML;
        $mail->AltBody = "Hola {$nombre},\n\nPara verificar tu correo abre este enlace:\n{$url}\n\nEl enlace vence en 24 horas y solo puede utilizarse una vez.";
        $mail->send();
    }

    /** Lee variables de Dotenv, del entorno del proceso o devuelve el valor por defecto. */
    private function env(string $name, string $default = ''): string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
        return $value === false || $value === null ? $default : (string) $value;
    }
}
