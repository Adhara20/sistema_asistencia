<?php
 
session_start();
 
// Token CSRF: se crea una vez por sesión y viaja en un input oculto (empleados)
// y se reutiliza en la petición de Google. El endpoint lo compara con el de la sesión.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
 

$googleClientId = $_ENV['GOOGLE_CLIENT_ID'] ?? '';
 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <!-- Librería oficial de Google Identity Services (genera el botón y el token) -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <title>Login</title>
</head>
<body>
 
    <div class="min-h-screen flex items-center justify-center p-4">
 
        <!-- ===== TARJETA 1: Empleados y Registradoras (número + contraseña) ===== -->
        <div id="card-empleados" class="bg-[var(--color-background)] rounded-2xl shadow-xl w-full max-w-sm p-12 text-center border border-[var(--color-card-bg)]">
 
            <h1 class="text-[length:var(--text-header-title)] font-bold text-[var(--color-primary)] mb-1">Iniciar Sesión</h1>
            <p class="text-[length:var(--text-description)] text-[var(--color-gris)] mb-6 font-medium">Empleados y Registradoras</p>
 
            <form id="formLogin" class="space-y-4 text-left">
                <input type="hidden" id="csrf_token" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
 
                <div>
                    <!-- type="text" (no "number"): las registradoras usan IDs como REG-001 -->
                    <label for="num_empleado" class="block text-label font-medium text-gris mb-1">No. Empleado / ID Registradora</label>
                    <input type="text" id="num_empleado" name="num_empleado" maxlength="10" autocomplete="username" class="text-input input-lg" placeholder="Ingrese su número o ID" required/>
                </div>
 
                <div>
                    <label for="password" class="block text-label font-medium text-gris mb-1">Contraseña</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" class="text-input input-lg" placeholder="••••••••" required/>
                </div>
 
                <div class="pt-4">
                    <button type="submit" class="w-full bg-[var(--color-primary)] hover:opacity-90 text-[var(--color-background)] text-[length:var(--text-button)] font-medium py-3 rounded-full shadow-md transition-all duration-200">
                        Iniciar Sesión</button>
                </div>
            </form>
 
            <div class="mt-6">
                <button type="button" onclick="toggleForm('admin')" class="text-[length:var(--text-description)] font-medium text-[var(--color-secondary)] hover:text-[var(--color-primary)] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                    Soy Administrador
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </div>
 
        <!-- ===== TARJETA 2: Administradores (Google) ===== -->
        <div id="card-admin" class="hidden bg-[var(--color-background)] rounded-2xl shadow-xl w-full max-w-sm p-16 text-center border border-[var(--color-card-bg)]">
            <h1 class="text-[length:var(--text-header-title)] font-bold text-[var(--color-primary)] mb-1">Iniciar Sesión como Administrador</h1>
 
            <p class="text-[length:var(--text-description)] text-[var(--color-gris)] mb-6 font-medium">Inicia sesión con tu cuenta de Google</p>
 
            <!--
                Aquí Google dibuja SU botón (lo hace login.js). Reemplaza al botón
                personalizado del diseño porque el token verificable solo lo entrega
                el botón oficial de Google.
            -->
            <div class="flex justify-center mb-6">
                <div id="botonGoogle" data-client-id="<?= htmlspecialchars($googleConfig['client_id'], ENT_QUOTES, 'UTF-8') ?>"></div>
            </div>
 
            <div class="space-y-2 text-left text-xs text-[var(--color-gris)] mb-6">
                <p>Solo Administradores pueden iniciar sesión con Google.*</p>
                <p>La cuenta debe estar registrada previamente en el sistema.*</p>
            </div>
            <div>
                <button type="button" onclick="toggleForm('empleados')" class="text-[length:var(--text-description)] font-medium text-[var(--color-secondary)] hover:text-[var(--color-primary)] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    No soy Administrador
                </button>
            </div>
        </div>
    </div>
 
    <!-- ALTERNA LAS TARJETAS -->
    <script>
      function toggleForm(vista) {
        const cardEmpleados = document.getElementById('card-empleados');
        const cardAdmin = document.getElementById('card-admin');
 
        if (vista === 'admin') {
          cardEmpleados.classList.add('hidden');
          cardAdmin.classList.remove('hidden');
        } else {
          cardAdmin.classList.add('hidden');
          cardEmpleados.classList.remove('hidden');
        }
      }
    </script>
 
    <script type="module" src="http://localhost:5173/resources/js/login/login.js"></script>
</body>
</html>