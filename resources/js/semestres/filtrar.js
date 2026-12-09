import axios from "axios";

const ENDPOINT_FILTRO_SEMESTRES =
  "/sistema_asistencia/app/endpoints/semestres/filtrar.php";

function escaparHtml(valor) {
  return String(valor ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function obtenerClaseEstado(estatusLower) {
  if (estatusLower === "en curso") return "estado-activo";
  if (estatusLower === "programado") return "estado-programado";
  return "estado-inactivo";
}

function renderizarFilasSemestres(semestres = []) {
  const tbody = document.querySelector("#tabla-semestres tbody") ??
    document.querySelector("table tbody");

  if (!tbody) return;

  if (!Array.isArray(semestres) || semestres.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="sin-resultados">No hay semestres que coincidan con el filtro.</td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = semestres
    .map((semestre) => {
      const estatusTexto = semestre.estatus ?? "";
      const estatusLower = estatusTexto.trim().toLowerCase();
      const claseEstado = obtenerClaseEstado(estatusLower);
      const id = escaparHtml(semestre.id_semestre);
      const nombre = escaparHtml(semestre.semestre);
      const inicio = escaparHtml(semestre.inicio || "—");
      const cierre = escaparHtml(semestre.cierre || "—");
      const cerradoPor = escaparHtml(
        semestre.cerrado_por_nombre ||
          semestre.nombre_cerrado_por ||
          semestre.usuario_cierre ||
          semestre.cerrado_por ||
          "—"
      );

      let accionesHtml = `<span class="texto-sin-acciones">—</span>`;

      if (estatusLower !== "cerrado") {
        const botonSecundario =
          estatusLower === "programado"
            ? `<button type="button"
                       class="boton-icono boton-iniciar btn-iniciar-semestre"
                       data-id="${id}"
                       data-semestre="${nombre}"
                       title="Iniciar semestre">
                 <svg viewBox="0 0 24 24" aria-hidden="true">
                   <circle cx="12" cy="12" r="9"></circle>
                   <path d="m9 12 2 2 4-4"></path>
                 </svg>
               </button>`
            : estatusLower === "en curso"
              ? `<button type="button"
                         class="boton-icono boton-eliminar btn-cerrar-semestre"
                         data-id="${id}"
                         data-semestre="${nombre}"
                         title="Cerrar semestre">
                   <svg viewBox="0 0 24 24" aria-hidden="true">
                     <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"></path>
                 </svg>
                 </button>`
              : "";

        accionesHtml = `
          <div class="acciones-lista">
            <button type="button"
                    class="boton-icono boton-editar"
                    data-id="${id}"
                    title="Editar semestre">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 20h9"></path>
                <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L9 17l-4 1 1-4Z"></path>
              </svg>
            </button>
            ${botonSecundario}
          </div>
        `;
      }

      return `
        <tr data-estatus="${escaparHtml(estatusLower)}">
          <td>${nombre}</td>
          <td>${inicio}</td>
          <td>${cierre}</td>
          <td>${cerradoPor}</td>
          <td>
            <span class="estado-registro ${claseEstado}">
              <span class="estado-indicador" aria-hidden="true"></span>
              ${escaparHtml(estatusTexto)}
            </span>
          </td>
          <td class="celda-acciones">${accionesHtml}</td>
        </tr>
      `;
    })
    .join("");
}

async function consultarSemestresFiltrados(estado = "") {
  try {
    const respuesta = await axios.get(ENDPOINT_FILTRO_SEMESTRES, {
      params: { estado },
    });

    if (respuesta.data?.success) {
      renderizarFilasSemestres(respuesta.data.semestres ?? []);
    }
  } catch (error) {
    console.error("Error al filtrar semestres:", error);
  }
}

document.addEventListener("click", (event) => {
  if (event.target.closest(".boton-aplicar-filtros")) {
    const estado = document.getElementById("filtro-estado")?.value ?? "";
    consultarSemestresFiltrados(estado);
  }

  if (event.target.closest(".boton-limpiar-filtros")) {
    const select = document.getElementById("filtro-estado");
    if (select) select.value = "";
    consultarSemestresFiltrados("");
  }
});

document.addEventListener("click", (event) => {
  const detallesFiltro = document.querySelector(".filtros-desplegables");
  if (!detallesFiltro || !detallesFiltro.hasAttribute("open")) {
    return;
  }

  if (!detallesFiltro.contains(event.target)) {
    detallesFiltro.removeAttribute("open");
  }
});