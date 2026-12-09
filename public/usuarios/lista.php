<?php

session_start();

// Solo administradores ven esta pantalla. (Los endpoints también lo verifican:
// esto solo evita mostrar una pantalla vacía a quien no debe estar aquí.)
if (($_SESSION['rol'] ?? '') !== 'Administrador') {
    header('Location: ../login.php');
    exit;
}

// Token CSRF para la acción "dar de baja" (la lista en sí es solo lectura).
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/controllers/UsuariosController.php';

$conexion = new Conexion();
$conn = $conexion->conectar();
$controller = new UsuariosController($conn);
$departamentos = $controller->obtenerDepartamentos(); // para el filtro de departamento

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia</title>
    <!-- CSS cargado dinámicamente desde Vite -->
    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/listas.css"></script>
</head>
<body>

    <!-- Layout principal que divide el Sidebar y el contenido -->
    <div class="app-layout">

    <!-- Incluir Sidebar y Header -->
      <?php
      include('../complementos/sidebar.php');
      include('../complementos/header.php')
      ?>

      <!-- MAIN (El cuadro azul muy claro para el contenido principal) -->
      <main class="app-main-container">

        <!-- Tarjeta blanca central de formulario o lista-->
        <div class="card-listas">

            <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <!-- Módulo de listas de usuarios -->
            <section class="modulo-listas">

                <!-- Encabezado y categorías -->
                <div class="lista-encabezado">

                    <div class="lista-titulos">
                        <h2 class="lista-titulo">Usuarios</h2>
                        <p class="lista-descripcion">
                            Usuarios registrados en el sistema
                        </p>
                    </div>

                    <!--
                        Pestañas. data-tabla = id de la tabla que muestran (tu diseño);
                        data-tipo = el tipo que se pide al servidor (lo usa el JS).
                        El número lo calcula el JS (usuarios Activos de cada tipo).
                    -->
                    <nav class="lista-categorias" aria-label="Tipo de usuario">
                        <button type="button" class="categoria-lista categoria-activa" data-tabla="tabla-empleados" data-tipo="empleados">
                            Empleados
                            <span class="categoria-contador" data-contador="empleados">0</span>
                        </button>

                        <button type="button" class="categoria-lista" data-tabla="tabla-admins" data-tipo="administradores">
                            Administradores
                            <span class="categoria-contador" data-contador="administradores">0</span>
                        </button>

                        <button type="button" class="categoria-lista" data-tabla="tabla-registradoras" data-tipo="registradoras">
                            Registradoras
                            <span class="categoria-contador" data-contador="registradoras">0</span>
                        </button>
                    </nav>

                </div>

                <!-- Barra de búsqueda, filtros y acción principal -->
                <div class="lista-barra-acciones">

                    <div class="lista-controles">

                        <!-- Búsqueda rápida: nombre/ubicación o número/ID -->
                        <label class="lista-busqueda">
                            <svg viewBox="0 0 24 24" aria-hidden="true" class="icono-busqueda">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m16 16 4 4"></path>
                            </svg>

                            <input
                                type="search"
                                id="busqueda"
                                name="buscar_usuario"
                                maxlength="100"
                                placeholder="Buscar por nombre o número..."
                                aria-label="Buscar usuarios">
                        </label>

                        <!-- Panel desplegable de filtros -->
                        <details class="filtros-desplegables" id="panelFiltros">

                            <summary
                                class="boton-filtros"
                                aria-label="Mostrar u ocultar filtros"
                                title="Filtros adicionales">

                                <svg viewBox="0 0 24 24" aria-hidden="true" class="icono-filtro">
                                    <path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"></path>
                                </svg>

                            </summary>

                            <div class="panel-filtros">
                                <h3 class="filtros-titulo">
                                    Filtrar usuarios
                                </h3>

                                <div class="filtros-campos">

                                    <div class="campo-filtro">
                                        <label for="filtro-estado">Estado</label>
                                        <select id="filtro-estado" name="estado" class="control-filtro">
                                            <option value="">Activos</option>
                                            <option value="Baja">Dados de baja</option>
                                        </select>
                                    </div>

                                    <!-- Solo aplica a empleados: el JS lo oculta en las otras pestañas -->
                                    <div class="campo-filtro" id="campoDepartamento">
                                        <label for="filtro-departamento">Departamento</label>
                                        <select id="filtro-departamento" name="departamento" class="control-filtro">
                                            <option value="">Todos los departamentos</option>
                                            <?php foreach ($departamentos as $dept): ?>
                                                <option value="<?= (int) $dept['id_departamento'] ?>">
                                                    <?= htmlspecialchars($dept['departamento'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                </div>

                                <div class="filtros-acciones">
                                    <button type="button" class="boton-limpiar-filtros" id="btnLimpiarFiltros">
                                        Limpiar
                                    </button>

                                    <button type="button" class="boton-aplicar-filtros" id="btnAplicarFiltros">
                                        Aplicar filtros
                                    </button>
                                </div>
                            </div>

                        </details>

                    </div>

                    <!-- El JS le pone el destino según la pestaña (?rol=Empleado / Administrador / Registradora) -->
                    <button type="button" class="boton-agregar-registro" id="btnNuevoUsuario">
                        <svg viewBox="0 0 24 24" aria-hidden="true" class="icono-agregar">
                            <path d="M12 5v14M5 12h14"></path>
                        </svg>

                        <span>Agregar usuario</span>
                    </button>

                </div>

                <!-- Tabla de empleados (el JS llena el <tbody>) -->
                <div class="lista-tabla-contenedor" id="tabla-empleados">
                    <table class="lista-tabla">
                        <thead>
                            <tr>
                                <th scope="col">No. Empleado</th>
                                <th scope="col">Nombre completo</th>
                                <th scope="col">Departamento</th>
                                <th scope="col">Puesto</th>
                                <th scope="col">Estatus</th>
                                <th scope="col" class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- Tabla de administradores -->
                <div class="lista-tabla-contenedor" id="tabla-admins" hidden>
                    <table class="lista-tabla">
                        <thead>
                            <tr>
                                <th scope="col">No. Empleado</th>
                                <th scope="col">Nombre completo</th>
                                <th scope="col">Correo electrónico</th>
                                <th scope="col">Puesto</th>
                                <th scope="col">Estatus</th>
                                <th scope="col" class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- Tabla de registradoras -->
                <div class="lista-tabla-contenedor" id="tabla-registradoras" hidden>
                    <table class="lista-tabla">
                        <thead>
                            <tr>
                                <th scope="col">ID registradora</th>
                                <th scope="col">Nombre / Ubicación</th>
                                <th scope="col">Estatus</th>
                                <th scope="col" class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

            </section>

        </div>
      </main>
    </div>

    <script type="module" src="http://localhost:5173/resources/js/usuarios/lista_usuarios.js"></script>
</body>
</html>