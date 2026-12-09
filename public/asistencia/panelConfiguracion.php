<?php

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/models/Semestres.php';

$conexion = new Conexion();
$conn = $conexion->conectar();

$semestresModel = new Semestres($conn);
$semestres = $semestresModel->listar();
$mapaAdmins = $semestresModel->listarAdministradores(); 

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia</title>
    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/listas.css"></script>
</head>
<body>

    <div class="app-layout">

      <?php
      include('../complementos/sidebar.php');
      include('../complementos/header.php')
      ?>

      <main class="app-main-container">
        
        <div class="card-listas"> 

            <section class="modulo-listas">

                <div class="lista-encabezado">

                    <div class="lista-titulos">
                        <h2 class="lista-titulo">Configuracion</h2>
                        <p class="lista-descripcion">
                            Configuracion de horarios y semestres
                        </p>
                    </div>

                </div>

                <div class="lista-barra-acciones">

                    <div class="lista-controles">

                        <details class="filtros-desplegables">
                            <summary class="boton-filtros" aria-label="Mostrar u ocultar filtros" title="Filtros adicionales">
                                <svg viewBox="0 0 24 24" aria-hidden="true" class="icono-filtro">
                                    <path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"></path>
                                </svg>
                            </summary>
                        
                            <div class="panel-filtros">
                                <h3 class="filtros-titulo">
                                    Filtrar semestres
                                </h3>
                        
                                <div class="filtros-campos">
                                    <div class="campo-filtro">
                                        <label for="filtro-estado">Estado</label>
                                        <select id="filtro-estado" name="estado" class="control-filtro">
                                            <option value="">Todos los estados</option>
                                            <option value="en curso">En curso</option>
                                            <option value="programado">Programado</option>
                                            <option value="cerrado">Cerrado</option>
                                        </select>
                                    </div>
                                </div>
                        
                                <div class="filtros-acciones">
                                    <button type="button" class="boton-limpiar-filtros">
                                        Limpiar
                                    </button>
                        
                                    <button type="button" class="boton-aplicar-filtros">
                                        Aplicar filtros
                                    </button>
                                </div>
                            </div>
                        </details>

                    </div>
                </div>

                <div class="lista-tabla-contenedor" id="tabla-semestres">
                    <table class="lista-tabla">
                        <thead>
                            <tr>
                                <th scope="col">Semestre</th>
                                <th scope="col">Inicio</th>
                                <th scope="col">Cierre</th>
                                <th scope="col">Cerrado por</th>
                                <th scope="col">Estatus</th>
                                <th scope="col" class="columna-acciones">Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (empty($semestres)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No hay semestres registrados.</td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $mapaAdmins = [];
                                $stmtAdmins = $conn->prepare("SELECT id_usuario, nombres, apellidos FROM usuarios WHERE rol = 'Administrador'");
                                $stmtAdmins->execute();
                                foreach ($stmtAdmins->fetchAll(PDO::FETCH_ASSOC) as $filaAdmin) {
                                    $idAdm          = (int) ($filaAdmin['id_usuario'] ?? 0);
                                    $nombreCompleto = trim(((string) ($filaAdmin['nombres'] ?? '')) . ' ' . ((string) ($filaAdmin['apellidos'] ?? '')));
                                    if ($idAdm > 0 && $nombreCompleto !== '') {
                                        $mapaAdmins[$idAdm] = $nombreCompleto;
                                    }
                                }
                                ?>
                                <?php foreach ($semestres as $semestre): ?>
                                    <?php
                                    $idSemestre     = (int) ($semestre['id_semestre'] ?? 0);
                                    $nombreSemestre = (string) ($semestre['semestre'] ?? '');
                                    $fechaInicio    = !empty($semestre['inicio']) ? date('Y/m/d', strtotime($semestre['inicio'])) : 'Sin definir';
                                    $fechaCierre    = !empty($semestre['cierre']) ? date('Y/m/d', strtotime($semestre['cierre'])) : 'Sin definir';
                                
                                    $estatusSemestre = trim((string) ($semestre['estatus'] ?? ''));
                                    $cerradoPorRaw   = trim((string) ($semestre['cerrado_por'] ?? ''));
                                    $idCerradoPor    = filter_var($cerradoPorRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                                
                                    if (strcasecmp($estatusSemestre, 'Cerrado') !== 0 || $cerradoPorRaw === '' || $cerradoPorRaw === '0') {
                                        $cerradoPor = '—';
                                    } elseif ($idCerradoPor !== false && $idCerradoPor !== null && isset($mapaAdmins[$idCerradoPor])) {
                                        $cerradoPor = $mapaAdmins[$idCerradoPor];
                                    } else {
                                        $cerradoPor = $cerradoPorRaw;
                                    }
                                
                                    $estatus      = (string) ($semestre['estatus'] ?? 'Programado');
                                    $estatusLower = mb_strtolower(trim($estatus), 'UTF-8');
                                
                                    $claseEstado = match ($estatusLower) {
                                        'en curso'   => 'estado-activo',
                                        'programado' => 'estado-programado',
                                        'cerrado'    => 'estado-inactivo',
                                        default      => 'estado-inactivo',
                                    };
                                    ?>
                                    <tr>
                                        <td class="dato-identificador"><?= htmlspecialchars($nombreSemestre, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="dato-nombre"><?= htmlspecialchars($fechaInicio, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($fechaCierre, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($cerradoPor, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="estado-registro <?= $claseEstado ?>">
                                                <span class="estado-indicador"></span>
                                                <?= htmlspecialchars($estatus, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="celda-acciones">
                                            <?php if ($estatusLower !== 'cerrado'): ?>
                                                <div class="acciones-lista">
                                                    <!-- Editar: visible mientras no esté Cerrado -->
                                                    <button type="button"
                                                            class="boton-icono boton-editar"
                                                            data-id="<?= $idSemestre ?>"
                                                            aria-label="Editar semestre <?= htmlspecialchars($nombreSemestre, ENT_QUOTES, 'UTF-8') ?>"
                                                            title="Editar semestre">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                                            <path d="M12 20h9"></path>
                                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L9 17l-4 1 1-4Z"></path>
                                                        </svg>
                                                    </button>
                                            
                                                    <?php if ($estatusLower === 'programado'): ?>
                                                        <!-- Iniciar: solo cuando está Programado -->
                                                        <button type="button"
                                                                class="boton-icono boton-iniciar btn-iniciar-semestre"
                                                                data-id="<?= $idSemestre ?>"
                                                                data-semestre="<?= htmlspecialchars($nombreSemestre, ENT_QUOTES, 'UTF-8') ?>"
                                                                aria-label="Iniciar semestre <?= htmlspecialchars($nombreSemestre, ENT_QUOTES, 'UTF-8') ?>"
                                                                title="Iniciar semestre">
                                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                                <circle cx="12" cy="12" r="9"></circle>
                                                                <path d="m9 12 2 2 4-4"></path>
                                                            </svg>
                                                        </button>
                                                    <?php elseif ($estatusLower === 'en curso'): ?>
                                                        <!-- Cerrar / eliminar: solo cuando ya está En curso -->
                                                        <button type="button"
                                                                class="boton-icono boton-eliminar btn-cerrar-semestre"
                                                                data-id="<?= $idSemestre ?>"
                                                                data-semestre="<?= htmlspecialchars($nombreSemestre, ENT_QUOTES, 'UTF-8') ?>"
                                                                aria-label="Cerrar semestre <?= htmlspecialchars($nombreSemestre, ENT_QUOTES, 'UTF-8') ?>"
                                                                title="Cerrar semestre">
                                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                                <circle cx="12" cy="12" r="9"></circle>
                                                                <path d="m14.5 9.5-5 5"></path>
                                                                <path d="m9.5 9.5 5 5"></path>
                                                            </svg>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="texto-sin-acciones"></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="flex items-center gap-8 justify-center mt-4" id="paginacion-semestres">
                    <button id="btn-pag-anterior"
                            disabled
                            aria-label="Página anterior"
                            class="rounded-md border border-slate-300 p-2.5 text-center text-sm transition-all shadow-sm hover:shadow-lg text-slate-600 hover:text-white hover:bg-slate-800 hover:border-slate-800 focus:text-white focus:bg-slate-800 focus:border-slate-800 active:border-slate-800 active:text-white active:bg-slate-800 disabled:pointer-events-none disabled:opacity-50 disabled:shadow-none"
                            type="button">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4">
                            <path fill-rule="evenodd" d="M11.03 3.97a.75.75 0 0 1 0 1.06l-6.22 6.22H21a.75.75 0 0 1 0 1.5H4.81l6.22 6.22a.75.75 0 1 1-1.06 1.06l-7.5-7.5a.75.75 0 0 1 0-1.06l7.5-7.5a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                        </svg>
                    </button>
                                                            
                    <p class="text-slate-600">
                        Pagina <strong id="pag-actual" class="text-slate-800">1</strong> de&nbsp;<strong id="pag-total" class="text-slate-800">1</strong>
                    </p>
                                                            
                    <button id="btn-pag-siguiente"
                            disabled
                            aria-label="Página siguiente"
                            class="rounded-md border border-slate-300 p-2.5 text-center text-sm transition-all shadow-sm hover:shadow-lg text-slate-600 hover:text-white hover:bg-slate-800 hover:border-slate-800 focus:text-white focus:bg-slate-800 focus:border-slate-800 active:border-slate-800 active:text-white active:bg-slate-800 disabled:pointer-events-none disabled:opacity-50 disabled:shadow-none"
                            type="button">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4">
                            <path fill-rule="evenodd" d="M12.97 3.97a.75.75 0 0 1 1.06 0l7.5 7.5a.75.75 0 0 1 0 1.06l-7.5 7.5a.75.75 0 1 1-1.06-1.06l6.22-6.22H3a.75.75 0 0 1 0-1.5h16.19l-6.22-6.22a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
            </section>
            <hr class="border-gray-200 mt-4">
            <!-- Módulo de horario -->
            <section class="modulo-listas mt-8 px-64">

                <!-- Bloque 1 -->
                <form id="form-horario">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="hora_entrada" class="block text-label font-medium text-gris mb-1">Hora de entrada</label>
                            <input type="time" id="hora_entrada" name="hora_entrada" class="text-input input-lg">
                        </div>
                        <div>
                            <label for="hora_salida" class="block text-label font-medium text-gris mb-1">Hora de salida</label>
                            <input type="time" id="hora_salida" name="hora_salida" class="text-input input-lg">
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-200">
                        <button type="button" id="btn-cancelar-horario" class="px-5 py-2.5 text-sm font-bold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-200 transition-all cursor-pointer">
                            Cancelar
                        </button>

                        <button type="submit" class="px-6 py-2.5 text-sm font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all cursor-pointer">
                            Aceptar
                        </button>
                    </div>
                </form>
            </section>
        </div>
      </main>
    </div>

</body>
<script src="../../resources/js/lista_usuarios.js"></script>
<script type="module" src="http://localhost:5173/resources/js/semestres/finalizar.js"></script>
<script type="module" src="http://localhost:5173/resources/js/semestres/filtrar.js"></script>
<script type="module" src="http://localhost:5173/resources/js/semestres/horario.js"></script>
<script type="module" src="http://localhost:5173/resources/js/semestres/paginado.js"></script>
</html>