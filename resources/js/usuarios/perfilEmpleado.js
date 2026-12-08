import axios from "axios";
import Swal from "sweetalert2";

const URL_ENDPOINT =
  "/sistema_asistencia/app/endpoints/usuarios/perfilEmpleado.php";

const tokenInput = document.getElementById("csrf_token");
const tabla = document.getElementById("tabla-historial-perfil");
const cuerpoTabla = tabla?.querySelector("tbody");

const filtroFecha = document.getElementById("filtro-fecha");
const filtroEntrada = document.getElementById("filtro-entrada");
const filtroSalida = document.getElementById("filtro-salida");

const botonAplicar = document.querySelector(".boton-aplicar-filtros");
const botonLimpiar = document.querySelector(".boton-limpiar-filtros");
const filtrosDetalles = document.querySelector(".filtros-desplegables");

let consultaActual = 0;

document.addEventListener("DOMContentLoaded", () => {
  consultarPerfil();
});

botonAplicar?.addEventListener("click", () => {
  consultarPerfil(obtenerFiltros());

  if (filtrosDetalles) {
    filtrosDetalles.open = false;
  }
});

botonLimpiar?.addEventListener("click", () => {
  if (filtroFecha) filtroFecha.value = "";
  if (filtroEntrada) filtroEntrada.value = "";
  if (filtroSalida) filtroSalida.value = "";

  if (filtrosDetalles) {
    filtrosDetalles.open = false;
  }

  consultarPerfil();
});

function obtenerFiltros() {
  const filtros = {};

  // El procedimiento recibe fecha_desde y fecha_hasta.
  // Para seleccionar un día, ambos valores deben ser iguales.
  if (filtroFecha?.value) {
    filtros.fecha_desde = filtroFecha.value;
    filtros.fecha_hasta = filtroFecha.value;
  }

  if (filtroEntrada?.value) {
    filtros.estatus_entrada = filtroEntrada.value;
  }

  if (filtroSalida?.value) {
    filtros.estatus_salida = filtroSalida.value;
  }

  return filtros;
}

async function consultarPerfil(filtros = {}) {
  if (!tokenInput?.value) {
    mostrarError("No se encontró el token CSRF. Recarga la página.");
    return;
  }

  if (!cuerpoTabla) {
    console.error("No se encontró el cuerpo de la tabla.");
    return;
  }

  const numeroConsulta = ++consultaActual;
  const datos = new FormData();

  Object.entries(filtros).forEach(([campo, valor]) => {
    datos.append(campo, valor);
  });

  try {
    mostrarEstadoTabla("Cargando historial...");

    const respuesta = await axios.post(URL_ENDPOINT, datos, {
      headers: {
        "X-CSRF-Token": tokenInput.value,
      },
    });

    if (numeroConsulta !== consultaActual) return;

    const resultado = respuesta.data;

    if (resultado?.success !== true) {
      throw new Error(resultado?.mensaje || "No se pudo consultar el perfil.");
    }

    mostrarPerfil(resultado.perfil);
    mostrarHistorial(resultado.historial);
    mostrarRetardos(resultado.retardos_semestre);
  } catch (error) {
    if (numeroConsulta !== consultaActual) return;

    console.error("Error al consultar el perfil:", error);

    mostrarEstadoTabla("No se pudo cargar el historial.");

    mostrarError(
      error.response?.data?.mensaje ||
        error.message ||
        "No se pudo conectar con el servidor.",
    );
  }
}

function mostrarPerfil(perfil) {
  if (!perfil) {
    throw new Error("El servidor no devolvió los datos del perfil.");
  }

  const asignaciones = {
    "perfil-codigo": perfil.codigo_usuario,
    "perfil-nombres": perfil.nombres,
    "perfil-apellidos": perfil.apellidos,
    "perfil-correo": perfil.correo_electronico,
    "perfil-puesto": perfil.puesto,
    "perfil-departamento": perfil.departamento,
  };

  Object.entries(asignaciones).forEach(([id, valor]) => {
    const elemento = document.getElementById(id);

    if (elemento) {
      elemento.textContent = valor ?? "No disponible";
    }
  });

  const nombreCompleto = [perfil.nombres, perfil.apellidos]
    .filter(Boolean)
    .join(" ");

  const nombre = document.getElementById("perfil-nombre");
  if (nombre) nombre.textContent = nombreCompleto || "Usuario";

  const subtitulo = document.getElementById("perfil-subtitulo");
  if (subtitulo) {
    subtitulo.textContent =
      [perfil.puesto, perfil.departamento].filter(Boolean).join(" · ") ||
      "Sin información adicional";
  }

  const avatar = document.getElementById("perfil-avatar");
  if (avatar) {
    avatar.textContent =
      nombreCompleto
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((palabra) => palabra.charAt(0).toUpperCase())
        .join("") || "--";
  }

  const estatus = document.getElementById("perfil-estatus");

  if (estatus) {
    const valor = perfil.estatus;
    const indicador = document.createElement("span");

    indicador.classList.add("estado-indicador");

    estatus.replaceChildren(
      indicador,
      document.createTextNode(
        valor === "Activo" || valor === "Baja" ? valor : "Estado no disponible",
      ),
    );

    estatus.classList.toggle("estado-activo", valor === "Activo");
    estatus.classList.toggle("estado-inactivo", valor === "Baja");
  }
}

function mostrarRetardos(retardos) {
  const elemento = document.getElementById("perfil-retardos");

  if (!elemento) {
    console.error("No se encontró el elemento #perfil-retardos en el HTML.");
    return;
  }

  const total = Number(retardos);

  elemento.textContent =
    retardos !== null &&
    retardos !== undefined &&
    Number.isInteger(total) &&
    total >= 0
      ? String(total)
      : "--";
}

function mostrarHistorial(historial) {
  if (!cuerpoTabla) return;

  cuerpoTabla.replaceChildren();

  if (!Array.isArray(historial) || historial.length === 0) {
    mostrarEstadoTabla("No hay registros de asistencia.");
    return;
  }

  historial.forEach((registro) => {
    const fila = document.createElement("tr");

    const valores = [
      registro.fecha,
      registro.entrada,
      registro.salida,
      registro.estatus_entrada,
      registro.estatus_salida,
    ];

    valores.forEach((valor) => {
      const celda = document.createElement("td");

      celda.textContent =
        valor === null || valor === undefined || valor === ""
          ? "—"
          : String(valor);

      fila.appendChild(celda);
    });

    cuerpoTabla.appendChild(fila);
  });
}

function mostrarEstadoTabla(mensaje) {
  if (!cuerpoTabla) return;

  cuerpoTabla.replaceChildren();

  const fila = document.createElement("tr");
  const celda = document.createElement("td");

  celda.colSpan = 5;
  celda.textContent = mensaje;

  fila.appendChild(celda);
  cuerpoTabla.appendChild(fila);
}

function mostrarError(mensaje) {
  Swal.fire({
    icon: "error",
    title: "No se pudo cargar el historial",
    text: mensaje,
    confirmButtonText: "Entendido",
  });
}
