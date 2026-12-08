<?php
// Iniciar sesión y generar el token CSRF si todavía no existe.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil del empleado | Sistema de Asistencia</title>

    <!-- CSS cargado dinámicamente desde Vite -->
    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/listas.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/perfil.css"></script>
</head>

<body>

    <!-- Token CSRF para las peticiones Axios -->
    <input
        type="hidden"
        id="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <!-- Layout principal -->
    <div class="app-layout">

        <!-- Sidebar y header -->
        <?php
        include('../complementos/sidebar.php');
include('../complementos/header.php');
?>

        <main class="app-main-container">

            <!-- Tarjeta 1: perfil del empleado -->
            <div class="card-listas">

                <section class="modulo-perfil">

                    <a href="../usuarios/lista.php" class="perfil-volver">
                        ← Volver a la lista
                    </a>

                    <!-- Encabezado del perfil -->
                    <div class="perfil-encabezado">

                        <div class="perfil-avatar" id="perfil-avatar">--</div>

                        <div>
                            <h2 class="perfil-nombre" id="perfil-nombre">
                                Cargando perfil...
                            </h2>

                            <p class="perfil-subtitulo" id="perfil-subtitulo">
                                Cargando información...
                            </p>

                            <span class="estado-registro" id="perfil-estatus">
                                <span class="estado-indicador"></span>
                                Estado no disponible
                            </span>
                        </div>

                        <!-- Acciones pendientes de conectar -->
                        <div class="perfil-acciones">
                            <button type="button" class="boton-peligro">
                                Dar de baja
                            </button>

                            <button type="button" class="boton-agregar-registro">
                                Editar perfil
                            </button>
                        </div>

                    </div>

                    <!-- Información del empleado -->
                    <h3 class="perfil-seccion-titulo">
                        Información del empleado
                    </h3>

                    <div class="perfil-datos">

                        <div class="perfil-dato">
                            <p class="perfil-dato-etiqueta">No. Empleado</p>
                            <p class="perfil-dato-valor" id="perfil-codigo">
                                Cargando...
                            </p>
                        </div>

                        <div class="perfil-dato">
                            <p class="perfil-dato-etiqueta">Nombres</p>
                            <p class="perfil-dato-valor" id="perfil-nombres">
                                Cargando...
                            </p>
                        </div>

                        <div class="perfil-dato">
                            <p class="perfil-dato-etiqueta">Apellidos</p>
                            <p class="perfil-dato-valor" id="perfil-apellidos">
                                Cargando...
                            </p>
                        </div>

                        <div class="perfil-dato">
                            <p class="perfil-dato-etiqueta">Correo electrónico</p>
                            <p class="perfil-dato-valor" id="perfil-correo">
                                Cargando...
                            </p>
                        </div>

                        <div class="perfil-dato">
                            <p class="perfil-dato-etiqueta">Puesto</p>
                            <p class="perfil-dato-valor" id="perfil-puesto">
                                Cargando...
                            </p>
                        </div>

                        <div class="perfil-dato">
                            <p class="perfil-dato-etiqueta">Departamento</p>
                            <p class="perfil-dato-valor" id="perfil-departamento">
                                Cargando...
                            </p>
                        </div>

                    </div>

                    <!-- Contadores pendientes de conectar con datos reales -->
                    <div class="perfil-contadores">

                        <div class="contador-card">
                            <p class="contador-titulo">
                                Retardos (semestre actual)
                            </p>

                            <p class="contador-valor" id="perfil-retardos">
                                --
                            </p>

                            <div
                                class="contador-barra"
                                id="barra-retardos"
                                style="--progreso: 0%"
                            ></div>

                            <p class="contador-estado" id="estado-retardos">
                                Información pendiente
                            </p>
                        </div>

                    </div>

                </section>

            </div>

            <!-- Tarjeta 2: historial individual de asistencia -->
            <div class="card-listas">

                <section class="modulo-listas">

                    <!-- Encabezado -->
                    <div class="lista-encabezado">
                        <div class="lista-titulos">
                            <h2 class="lista-titulo">
                                Historial de asistencia
                            </h2>

                            <p class="lista-descripcion" id="descripcion-historial">
                                Entradas, salidas y retardos del empleado.
                            </p>
                        </div>
                    </div>

                    <!-- Filtros -->
                    <div class="lista-barra-acciones">

                        <div class="lista-controles">

                            <details class="filtros-desplegables">

                                <summary
                                    class="boton-filtros"
                                    aria-label="Mostrar u ocultar filtros"
                                    title="Filtros adicionales"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                        class="icono-filtro"
                                    >
                                        <path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"></path>
                                    </svg>
                                </summary>

                                <div class="panel-filtros">

                                    <h3 class="filtros-titulo">
                                        Filtrar historial
                                    </h3>

                                    <div class="filtros-campos">

                                        <div class="campo-filtro">
                                            <label for="filtro-fecha">Fecha</label>
                                            <input
                                                type="date"
                                                id="filtro-fecha"
                                                name="fecha"
                                                class="control-filtro"
                                            >
                                        </div>

                                        <div class="campo-filtro">
                                            <label for="filtro-entrada">
                                                Estatus de entrada
                                            </label>

                                            <select
                                                id="filtro-entrada"
                                                name="estatus_entrada"
                                                class="control-filtro"
                                            >
                                                <option value="">Todos</option>
                                                <option value="A tiempo">A tiempo</option>
                                                <option value="Retardo">Retardo</option>
                                            </select>
                                        </div>

                                        <div class="campo-filtro">
                                            <label for="filtro-salida">
                                                Estatus de salida
                                            </label>
                                            
                                                    <select id="filtro-salida" name="estatus_salida" class="control-filtro">
                                                        <option value="">Todos</option>
                                                        <option value="Horas Completas">Horas completas</option>
                                                        <option value="Horas Incompletas">Horas incompletas</option>
                                                        <option value="Tiempo Extra">Horas extras</option>
                                                    </select>
                                        </div>

                                    </div>

                                    <div class="filtros-acciones">
                                        <button
                                            type="button"
                                            class="boton-limpiar-filtros"
                                        >
                                            Limpiar
                                        </button>

                                        <button
                                            type="button"
                                            class="boton-aplicar-filtros"
                                        >
                                            Aplicar filtros
                                        </button>
                                    </div>

                                </div>

                            </details>

                        </div>

                    </div>

                    <!-- Tabla del historial -->
                    <div class="lista-tabla-contenedor">

                        <table class="lista-tabla" id="tabla-historial-perfil">

                            <thead>
                                <tr>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Entrada</th>
                                    <th scope="col">Salida</th>
                                    <th scope="col">Estatus entrada</th>
                                    <th scope="col">Estatus salida</th>
                                </tr>
                            </thead>

                            <!-- JavaScript insertará aquí los registros -->
                            <tbody id="cuerpo-historial-perfil">
                                <tr>
                                    <td colspan="6">Cargando historial...</td>
                                </tr>
                            </tbody>

                        </table>

                    </div>

                </section>

            </div>

        </main>

    </div>

    <!-- JavaScript del perfil -->
    <script
        type="module"
        src="http://localhost:5173/resources/js/usuarios/perfilEmpleado.js"
    ></script>

</body>
</html>