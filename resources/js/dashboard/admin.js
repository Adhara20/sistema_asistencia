import axios from "axios";
import Swal from "sweetalert2";

const urlDashboard = "/sistema_asistencia/app/endpoints/dashboard/admin.php";

const token = document.querySelector("#csrf_token")?.value;

// Listas del dashboard
const listaAsistenciaHoy = document.querySelector("#lista-asistencia-hoy");
const listaRiesgo = document.querySelector("#lista-riesgo");
const listaDespido = document.querySelector("#lista-despido");

// Métricas de hoy
const totalHoy = document.querySelector("#total-hoy");
const aTiempoHoy = document.querySelector("#a-tiempo-hoy");
const porcentajeATiempoHoy = document.querySelector("#porcentaje-a-tiempo-hoy");
const retardosHoy = document.querySelector("#retardos-hoy");
const porcentajeRetardosHoy = document.querySelector(
  "#porcentaje-retardos-hoy",
);

// Métricas del semestre
const totalRegistros = document.querySelector("#total-registros");
const entradasATiempo = document.querySelector("#entradas-a-tiempo");
const totalRetardos = document.querySelector("#total-retardos");
const porcentajePuntualidad = document.querySelector("#porcentaje-puntualidad");

consultarDashboard();

// Consultar datos del dashboard
async function consultarDashboard() {
  if (!token) {
    mostrarError("No se encontró el token CSRF. Recarga la página.");
    return;
  }

  mostrarCargando();

  try {
    const respuesta = await axios.post(
      urlDashboard,
      {},
      {
        headers: {
          "X-CSRF-Token": token,
        },
      },
    );

    // Tests
    console.log("Respuesta completa:", respuesta);
    console.log("Datos del dashboard:", respuesta.data);

    const resultado = respuesta.data;

    if (resultado?.success !== true) {
      throw new Error(
        resultado?.mensaje ?? "No se pudo consultar el dashboard.",
      );
    }

    const datos = resultado.datos;

    if (!datos || typeof datos !== "object") {
      throw new Error("El servidor devolvió una respuesta no válida.");
    }

    mostrarAsistenciaHoy(datos.asistencia_hoy);
    mostrarResumenSemestre(datos.resumen_semestre);
    mostrarNotificaciones(datos.notificaciones);
  } catch (error) {
    console.error("Error al consultar el dashboard:", error);

    limpiarDashboard();

    mostrarError(
      error.response?.data?.mensaje ??
        error.message ??
        "No se pudo conectar con el servidor.",
    );
  }
}

// Mostrar los mensajes de carga
function mostrarCargando() {
  mostrarEstadoLista(listaAsistenciaHoy, "Cargando asistencias...");
  mostrarEstadoLista(listaRiesgo, "Cargando notificaciones...");
  mostrarEstadoLista(listaDespido, "Cargando notificaciones...");
}

// Mostrar asistencias de hoy y calcular sus métricas

// Mostrar asistencias de hoy y calcular sus métricas
function mostrarAsistenciaHoy(registros) {
  if (!Array.isArray(registros)) {
    mostrarEstadoLista(
      listaAsistenciaHoy,
      "No se pudieron cargar las asistencias.",
    );

    actualizarMetricasHoy([]);
    return;
  }

  actualizarMetricasHoy(registros);

  if (!listaAsistenciaHoy) return;

  listaAsistenciaHoy.replaceChildren();

  if (registros.length === 0) {
    mostrarEstadoLista(
      listaAsistenciaHoy,
      "Todavía no hay asistencias registradas hoy.",
    );
    return;
  }

  registros.forEach((registro) => {
    // Elemento principal de la asistencia
    const elemento = document.createElement("li");
    elemento.classList.add("dashboard-item");

    // Nombre del empleado
    const nombre = document.createElement("p");
    nombre.classList.add("item-nombre");
    nombre.textContent = registro.nombre_completo ?? "Sin nombre";

    // Contenedor de hora y estado
    const meta = document.createElement("div");
    meta.classList.add("item-meta");

    const hora = document.createElement("span");
    hora.textContent = formatearHora(registro.entrada);

    // Insignia de estado
    const estado = document.createElement("span");
    estado.classList.add("dashboard-badge");

    if (registro.estatus_entrada === "Retraso") {
      estado.classList.add("badge-alerta");
      estado.textContent = "Retardo";
    } else {
      estado.classList.add("badge-exito");
      estado.textContent = registro.estatus_entrada ?? "Sin información";
    }

    // Mantener el orden visual del diseño original
    meta.append(hora, estado);
    elemento.append(nombre, meta);

    listaAsistenciaHoy.appendChild(elemento);
  });
}

// Calcular las métricas de asistencia del día
function actualizarMetricasHoy(registros) {
  const total = registros.length;

  const cantidadATiempo = registros.filter(
    (registro) => registro.estatus_entrada === "A tiempo",
  ).length;

  const cantidadRetardos = registros.filter(
    (registro) => registro.estatus_entrada === "Retraso",
  ).length;

  const porcentajeATiempo = total > 0 ? (cantidadATiempo / total) * 100 : 0;

  const porcentajeRetardos = total > 0 ? (cantidadRetardos / total) * 100 : 0;

  establecerTexto(totalHoy, total);
  establecerTexto(aTiempoHoy, cantidadATiempo);
  establecerTexto(porcentajeATiempoHoy, `(${porcentajeATiempo.toFixed(1)}%)`);
  establecerTexto(retardosHoy, cantidadRetardos);
  establecerTexto(porcentajeRetardosHoy, `(${porcentajeRetardos.toFixed(1)}%)`);
}

// Mostrar el resumen del semestre
function mostrarResumenSemestre(resumen) {
  if (!resumen || typeof resumen !== "object") {
    console.error("El resumen del semestre no es válido.");
    return;
  }

  establecerTexto(totalRegistros, resumen.total_registros ?? 0);
  establecerTexto(entradasATiempo, resumen.entradas_a_tiempo ?? 0);
  establecerTexto(totalRetardos, resumen.total_retardos ?? 0);

  const porcentaje = Number(resumen.porcentaje_puntualidad ?? 0);

  establecerTexto(
    porcentajePuntualidad,
    `${Number.isFinite(porcentaje) ? porcentaje : 0}%`,
  );
}

// Separar las notificaciones por tipo
function mostrarNotificaciones(notificaciones) {
  if (!Array.isArray(notificaciones)) {
    mostrarEstadoLista(
      listaRiesgo,
      "No se pudieron cargar las notificaciones.",
    );

    mostrarEstadoLista(
      listaDespido,
      "No se pudieron cargar las notificaciones.",
    );

    return;
  }

  const advertencias = notificaciones.filter(
    (notificacion) => notificacion.tipo === "Advertencia",
  );

  const avisosDespido = notificaciones.filter(
    (notificacion) => notificacion.tipo === "Aviso Despido",
  );

  dibujarNotificaciones(
    listaRiesgo,
    advertencias,
    "No hay empleados con advertencias pendientes.",
  );

  dibujarNotificaciones(
    listaDespido,
    avisosDespido,
    "No hay avisos de despido pendientes.",
  );
}

// Dibujar notificaciones sin insertar HTML dinámico
function dibujarNotificaciones(contenedor, notificaciones, mensajeVacio) {
  if (!contenedor) return;

  contenedor.replaceChildren();

  if (notificaciones.length === 0) {
    mostrarEstadoLista(contenedor, mensajeVacio);
    return;
  }

  notificaciones.forEach((notificacion) => {
    const elemento = document.createElement("li");

    const nombre = document.createElement("p");
    nombre.textContent = notificacion.nombre_completo ?? "Empleado sin nombre";

    const codigo = document.createElement("p");
    codigo.textContent = `Código: ${notificacion.numero_empleado ?? "Sin código"}`;

    const departamento = document.createElement("p");
    departamento.textContent = `Departamento: ${notificacion.departamento ?? "Sin departamento"}`;

    const mensaje = document.createElement("p");
    mensaje.textContent = notificacion.mensaje ?? "Sin detalles disponibles.";

    elemento.append(nombre, codigo, departamento, mensaje);
    contenedor.appendChild(elemento);
  });
}

// Mostrar un mensaje en las listas existentes
function mostrarEstadoLista(contenedor, mensaje) {
  if (!contenedor) return;

  contenedor.replaceChildren();

  const elemento = document.createElement("li");
  elemento.classList.add("dashboard-vacio");
  elemento.textContent = mensaje;

  contenedor.appendChild(elemento);
}

// Actualizar el texto de una métrica
function establecerTexto(elemento, valor) {
  if (elemento) {
    elemento.textContent = String(valor);
  }
}

// Formatear una hora de MySQL
function formatearHora(hora) {
  if (!hora) return "Sin hora";

  const partes = String(hora).split(":");

  if (partes.length < 2) return String(hora);

  return `${partes[0]}:${partes[1]}`;
}

// Limpiar los datos si falla la consulta
function limpiarDashboard() {
  mostrarEstadoLista(
    listaAsistenciaHoy,
    "No se pudieron cargar las asistencias.",
  );

  mostrarEstadoLista(listaRiesgo, "No se pudieron cargar las notificaciones.");

  mostrarEstadoLista(listaDespido, "No se pudieron cargar las notificaciones.");

  actualizarMetricasHoy([]);

  establecerTexto(totalRegistros, 0);
  establecerTexto(entradasATiempo, 0);
  establecerTexto(totalRetardos, 0);
  establecerTexto(porcentajePuntualidad, "0%");
}

// Mostrar errores
function mostrarError(mensaje) {
  Swal.fire({
    icon: "error",
    title: "No se pudo cargar el dashboard",
    text: mensaje,
    confirmButtonText: "Entendido",
  });
}
