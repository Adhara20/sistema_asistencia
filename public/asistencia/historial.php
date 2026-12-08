<?php

session_start();

// Generar token CSRF y guardarlo en la sesión
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/models/Departamentos.php';
require_once dirname(__DIR__, 2) . '/app/models/Semestres.php';


// Aquí también debe estar cargada la conexión a la base de datos.
$conexion = new Conexion();
$conn = $conexion->conectar();

// Crear los objetos usando la conexión real del proyecto
$modeloSemestres = new Semestres($conn);
$modeloDepartamentos = new Departamentos($conn);

// Consultar los datos
$semestres = $modeloSemestres->listar();
$departamentos = $modeloDepartamentos->obtenerTodos();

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

<!-- ENVIAR TOKEN CSRF -->
<input
    type="hidden"
    id="csrf_token"
    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="app-layout">

      <?php
      include('../complementos/sidebar.php');
include('../complementos/header.php')
?>

      <main class="app-main-container">
        <div class="card-listas"> 

            <div class="lista-titulos">
                <h2 class="lista-titulo">Historial de Asistencia</h2>
                <p class="lista-descripcion">Consulta y filtra los registros de entrada, salida y retardos del personal.</p>
            </div>
            


<div class="lista-barra-acciones">
  <div class="lista-controles">
    <label class="lista-busqueda">
      <!-- Conserva aquí tu icono de búsqueda -->
      <input
        type="search"
        id="buscar-historial"
        placeholder="Buscar empleado..."
      >
    </label>

    <details class="filtros-desplegables">
      <summary
        class="boton-filtros"
        title="Filtros adicionales"
        aria-label="Mostrar u ocultar filtros"
      >
        <!-- Conserva aquí tu SVG del icono de filtros -->
        <svg
          class="icono-filtro"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path d="M4 6h16M7 12h10m-7 6h4" />
        </svg>
      </summary>

      
<div class="panel-filtros">
  <h3 class="filtros-titulo">Filtrar asistencia</h3>

  <div class="filtros-campos">
    <div class="campo-filtro">
      <label for="filtro-semestre">Semestre</label>
      <select
        id="filtro-semestre"
        name="id_semestre"
        class="control-filtro"
      >
        <option value="">Todos los semestres</option>
    <?php foreach ($semestres as $semestre): ?>
        <option value="<?= htmlspecialchars((string) $semestre['id_semestre'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars((string) $semestre['semestre'], ENT_QUOTES, 'UTF-8') ?>
        </option>
    <?php endforeach; ?>
      </select>
    </div>

    <div class="campo-filtro">
      <label for="filtro-fecha-desde">Fecha desde</label>
      <input
        type="date"
        id="filtro-fecha-desde"
        name="fecha_desde"
        class="control-filtro"
      >
    </div>

    <div class="campo-filtro">
      <label for="filtro-fecha-hasta">Fecha hasta</label>
      <input
        type="date"
        id="filtro-fecha-hasta"
        name="fecha_hasta"
        class="control-filtro"
      >
    </div>

    <div class="campo-filtro">
      <label for="filtro-departamento">Departamento</label>
      <select
        id="filtro-departamento"
        name="id_departamento"
        class="control-filtro"
      >
        <option value="">Todos los departamentos</option>
    <?php foreach ($departamentos as $departamento): ?>
        <option value="<?= htmlspecialchars((string) $departamento['id_departamento'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars((string) $departamento['departamento'], ENT_QUOTES, 'UTF-8') ?>
        </option>
    <?php endforeach; ?>
      </select>
    </div>

    <div class="campo-filtro">
      <label for="filtro-estatus-entrada">Estado de entrada</label>
      <select
        id="filtro-estatus-entrada"
        name="estatus_entrada"
        class="control-filtro"
      >
        <option value="">Todos</option>
        <option value="A tiempo">A tiempo</option>
        <option value="Retraso">Retraso</option>
      </select>
    </div>

    <div class="campo-filtro">
      <label for="filtro-estatus-salida">Estado de salida</label>
      <select
        id="filtro-estatus-salida"
        name="estatus_salida"
        class="control-filtro"
      >
        <option value="">Todos</option>
        <option value="Horas Completas">Horas completas</option>
        <option value="Horas Incompletas">Horas incompletas</option>
        <option value="Tiempo Extra">Tiempo extra</option>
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




            <div class="lista-tabla-contenedor">
                <table class="lista-tabla">
                    <thead>
                      <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">No. Empleado</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Depto</th>
                        <th scope="col">Entrada</th>
                        <th scope="col">Salida</th>
                        <th scope="col">Est. Entrada</th>
                        <th scope="col">Est. Salida</th>
                      </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
       
          
        </div>
      </main>

    </div>

</body>
<script src="../../resources/js/lista_usuarios.js"></script>

<script
    type="module"
    src="http://localhost:5173/resources/js/asistencia/historial.js">
</script>
</html>