import axios from "axios";
import Swal from "sweetalert2";

const tabla = document.querySelector(".lista-tabla");
const cuerpoTabla = tabla?.querySelector("tbody");
const token = document.querySelector("#csrf_token")?.value;

const urlHistorial =
  "/sistema_asistencia/app/endpoints/asistencia/historial.php";

// Controles de búsqueda y filtros
const buscarInput = document.querySelector("#buscar-historial");
const filtrosDetalles = document.querySelector(".filtros-desplegables");
const panelFiltros = filtrosDetalles?.querySelector(".panel-filtros");

const botonAplicar = filtrosDetalles?.querySelector(".boton-aplicar-filtros");

const botonLimpiar = filtrosDetalles?.querySelector(".boton-limpiar-filtros");

const camposFiltros = [
  "id_semestre",
  "fecha_desde",
  "fecha_hasta",
  "id_departamento",
  "estatus_entrada",
  "estatus_salida",
];

let temporizadorBusqueda;
let consultaActual = 0;

// Cargar el historial inicial
consultarHistorial();

// Búsqueda por empleado, con una pequeña pausa al escribir
buscarInput?.addEventListener("input", () => {
  clearTimeout(temporizadorBusqueda);

  temporizadorBusqueda = setTimeout(() => {
    consultarHistorial(obtenerFiltros());
  }, 350);
});

// Aplicar filtros
botonAplicar?.addEventListener("click", () => {
  consultarHistorial(obtenerFiltros());

  // Cerrar el panel después de aplicar
  if (filtrosDetalles) {
    filtrosDetalles.open = false;
  }
});

// Limpiar filtros y búsqueda
botonLimpiar?.addEventListener("click", () => {
  clearTimeout(temporizadorBusqueda);

  camposFiltros.forEach((campo) => {
    const elemento = panelFiltros?.querySelector(`[name="${campo}"]`);

    if (elemento) {
      elemento.value = "";
    }
  });

  if (buscarInput) {
    buscarInput.value = "";
  }

  if (filtrosDetalles) {
    filtrosDetalles.open = false;
  }

  consultarHistorial();
});

// Recopilar los filtros seleccionados
function obtenerFiltros() {
  const filtros = {};

  camposFiltros.forEach((campo) => {
    const elemento = panelFiltros?.querySelector(`[name="${campo}"]`);

    if (elemento?.value) {
      filtros[campo] = elemento.value;
    }
  });

  const empleado = buscarInput?.value.trim();

  if (empleado) {
    filtros.empleado = empleado;
  }

  return filtros;
}

// Consultar el historial mediante Axios
async function consultarHistorial(filtros = {}) {
  if (!cuerpoTabla) {
    console.error("No se encontró el cuerpo de la tabla.");
    return;
  }

  if (!token) {
    mostrarError("No se encontró el token CSRF. Recarga la página.");
    return;
  }

  // Identificar la consulta más reciente
  const numeroConsulta = ++consultaActual;

  const datos = new FormData();

  Object.entries(filtros).forEach(([campo, valor]) => {
    if (valor !== "" && valor !== null && valor !== undefined) {
      datos.append(campo, valor);
    }
  });

  try {
    mostrarEstadoTabla("Cargando historial...");

    const respuesta = await axios.post(urlHistorial, datos, {
      headers: {
        "X-CSRF-Token": token,
      },
    });

    // Ignorar respuestas de búsquedas anteriores
    if (numeroConsulta !== consultaActual) {
      return;
    }

    const resultado = respuesta.data;

    if (resultado?.success !== true) {
      throw new Error(
        resultado?.mensaje ?? "No se pudo consultar el historial.",
      );
    }

    dibujarHistorial(resultado.datos);
  } catch (error) {
    // No mostrar errores de consultas que ya quedaron atrás
    if (numeroConsulta !== consultaActual) {
      return;
    }

    console.error("Error al consultar el historial:", error);

    cuerpoTabla.replaceChildren();

    mostrarError(
      error.response?.data?.mensaje ??
        error.message ??
        "No se pudo conectar con el servidor.",
    );
  }
}

// Mostrar mensajes de carga o ausencia de registros
function mostrarEstadoTabla(mensaje) {
  if (!cuerpoTabla) return;

  cuerpoTabla.replaceChildren();

  const fila = document.createElement("tr");
  const celda = document.createElement("td");

  celda.colSpan = 8;
  celda.textContent = mensaje;

  fila.appendChild(celda);
  cuerpoTabla.appendChild(fila);
}

// Construir las filas de forma segura
function dibujarHistorial(registros) {
  if (!cuerpoTabla) return;

  cuerpoTabla.replaceChildren();

  if (!Array.isArray(registros) || registros.length === 0) {
    mostrarEstadoTabla("No hay registros de asistencia.");
    return;
  }

  registros.forEach((registro) => {
    const fila = document.createElement("tr");

    const valores = [
      registro.fecha,
      registro.numero_empleado,
      registro.nombre_completo,
      registro.departamento,
      registro.entrada,
      registro.salida ?? "Sin salida",
      registro.estatus_entrada,
      registro.estatus_salida ?? "Pendiente",
    ];

    valores.forEach((valor, indice) => {
      const celda = document.createElement("td");

      if (indice === 1) {
        celda.classList.add("dato-identificador");
      }

      if (indice === 2) {
        celda.classList.add("dato-nombre");
      }

      celda.textContent = valor ?? "Sin información";
      fila.appendChild(celda);
    });

    cuerpoTabla.appendChild(fila);
  });
}

// Mostrar errores
function mostrarError(mensaje) {
  Swal.fire({
    icon: "error",
    title: "No se pudo cargar el historial",
    text: mensaje,
    confirmButtonText: "Entendido",
  });
}
