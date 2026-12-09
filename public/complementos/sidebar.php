
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$rol = $_SESSION['rol'] ?? '';

$baseUrl = '/sistema_asistencia/public';

// Rutas disponibles según el rol.
$opciones = [];

if ($rol === 'Administrador') {
    $opciones = [
        [
            'texto' => 'Inicio',
            'url' => $baseUrl . '/dashboard/admin.php',
            'icono' => 'inicio'
        ],
        [
            'texto' => 'Usuarios',
            'url' => $baseUrl . '/usuarios/lista.php',
            'icono' => 'usuarios'
        ],
        [
            'texto' => 'Asistencia',
            'url' => $baseUrl . '/asistencia/historial.php',
            'icono' => 'asistencia'
        ],
        [
            'texto' => 'Configuración',
            'url' => $baseUrl . '/asistencia/panelConfiguracion.php',
            'icono' => 'configuracion'
        ]
    ];

} elseif ($rol === 'Empleado') {
    $opciones = [
        [
            'texto' => 'Mi perfil',
            'url' => $baseUrl . '/usuarios/perfilEmpleado.php',
            'icono' => 'perfil'
        ],
        [
            'texto' => 'Mi historial',
            'url' => $baseUrl . '/asistencia/historial.php',
            'icono' => 'asistencia'
        ]
    ];
}

// La Registradora no recibe opciones de navegación.
?>

<!-- SIDEBAR -->
<aside class="app-sidebar">

    <div class="sidebar-top sidebar-logo-trigger">
        <div class="logo">SCA</div>

        <button
            id="sidebar-toggle"
            class="sidebar-toggle-btn"
            aria-label="Alternar menú"
            type="button"
        >
            <svg class="w-5 h-5"
                 fill="none"
                 stroke="currentColor"
                 viewBox="0 0 24 24">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 6h16M4 12h16M4 18h16">
                </path>
            </svg>
        </button>
    </div>

    <div class="options-menu">

        <?php foreach ($opciones as $opcion): ?>

            <a href="<?= htmlspecialchars(
                $opcion['url'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

                <?php if ($opcion['icono'] === 'inicio'): ?>
                    <svg class="w-5 h-5"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M3 12l2-2 7-7 7 7M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 01-1 1h-3m-6 0v-4a1 1 0 011-1h2a1 1 0 011 1v4m-6 0h6">
                        </path>
                    </svg>

                <?php elseif ($opcion['icono'] === 'usuarios'): ?>
                    <svg class="w-5 h-5"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z">
                        </path>
                    </svg>

                <?php elseif ($opcion['icono'] === 'asistencia'): ?>
                    <svg class="w-5 h-5"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>

                <?php elseif ($opcion['icono'] === 'configuracion'): ?>
                    <svg class="w-5 h-5"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                        </path>
                    </svg>

                <?php else: ?>
                    <svg class="w-5 h-5"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M20 21a8 8 0 00-16 0m12-13a4 4 0 11-8 0 4 4 0 018 0z">
                        </path>
                    </svg>
                <?php endif; ?>

                <span><?= htmlspecialchars(
                    $opcion['texto'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?></span>

            </a>

        <?php endforeach; ?>

        <!-- Cerrar sesión: disponible para todos los roles -->
        <a
            href="#"
            id="btnCerrarSesion"
            class="sidebar-logout"
            data-csrf="<?= htmlspecialchars(
                $_SESSION['csrf_token'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >
            <svg class="w-5 h-5"
                 fill="none"
                 stroke="currentColor"
                 viewBox="0 0 24 24"
                 aria-hidden="true">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4m-5-3 5-5-5-5m5 5H3">
                </path>
            </svg>

            <span>Cerrar sesión</span>
        </a>

    </div>
</aside>

<script src="/sistema_asistencia/resources/js/sidebar.js"></script>
<script
    type="module"
    src="http://localhost:5173/resources/js/login/cerrar_sesion.js">
</script>
