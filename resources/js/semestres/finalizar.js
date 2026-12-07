import axios from "axios";
import Swal from "sweetalert2";

function obtenerCsrfToken() {
  return (
    document
      .querySelector('meta[name="csrf-token"]')
      ?.getAttribute("content") ??
    document.querySelector('[name="csrf_token"]')?.value ??
    ""
  );
}

document.addEventListener("click", async (event) => {
  const botonCerrar = event.target.closest(".btn-cerrar-semestre");
  const botonIniciar = event.target.closest(".btn-iniciar-semestre");

  if (!botonCerrar && !botonIniciar) return;

  if (botonCerrar) {
    const idSemestre = botonCerrar.dataset.id;
    const nombreSemestre = botonCerrar.dataset.semestre ?? "actual";

    // Primera confirmación: Sí / No
    const confirmacionCierre = await Swal.fire({
      icon: "question",
      title: "¿Desea cerrar el semestre actual?",
      text: `Semestre: ${nombreSemestre}`,
      showCancelButton: true,
      confirmButtonText: "Sí",
      cancelButtonText: "No",
      reverseButtons: true,
    });

    if (!confirmacionCierre.isConfirmed) return;

    // Segunda confirmación: Ahora / Después
    const decisionNuevoSemestre = await Swal.fire({
      icon: "question",
      title: "Se creará un nuevo Semestre",
      text: "¿Desea Iniciarlo ahora o despúes?",
      showCancelButton: true,
      showCloseButton: true,
      confirmButtonText: "Ahora",
      cancelButtonText: "Después",
      reverseButtons: true,
    });

    if (
      decisionNuevoSemestre.isDismissed &&
      decisionNuevoSemestre.dismiss !== Swal.DismissReason.cancel
    ) {
      return;
    }

    // Ahora = 1  Después = 0
    const iniciarNuevo = decisionNuevoSemestre.isConfirmed ? 1 : 0;

    try {
      const token = obtenerCsrfToken();

      const respuesta = await axios.post(
        "/sistema_asistencia/app/endpoints/semestres/finalizar.php",
        {
          id_semestre: idSemestre,
          iniciar_nuevo: iniciarNuevo,
        },
        {
          headers: {
            "X-CSRF-Token": token,
          },
        }
      );

      if (respuesta.data.success) {
        await Swal.fire({
          icon: "success",
          title: "Semestre cerrado",
          text: respuesta.data.mensaje,
          confirmButtonText: "Aceptar",
        });

        window.location.href =
          "/sistema_asistencia/public/asistencia/panelConfiguracion.php?cierre=exito";
      } else {
        Swal.fire({
          icon: "warning",
          title: "No se pudo cerrar",
          text:
            respuesta.data.mensaje ??
            "Ocurrió un problema al cerrar el semestre.",
          confirmButtonText: "Entendido",
        });
      }
    } catch (error) {
      const mensaje =
        error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.";

      Swal.fire({
        icon: "error",
        title: "Error",
        text: mensaje,
        confirmButtonText: "Entendido",
      });

      console.error(error);
    }

    return;
  }

  // INICIAR / ACTIVAR SEMESTRE
  if (botonIniciar) {
    const idSemestre = botonIniciar.dataset.id;
    const nombreSemestre = botonIniciar.dataset.semestre ?? "";

    const confirmacionInicio = await Swal.fire({
      icon: "question",
      title: "¿Desea iniciar este semestre?",
      text: nombreSemestre ? `Semestre: ${nombreSemestre}` : undefined,
      showCancelButton: true,
      confirmButtonText: "Sí, iniciar",
      cancelButtonText: "Cancelar",
      reverseButtons: true,
    });

    if (!confirmacionInicio.isConfirmed) return;

    try {
      const token = obtenerCsrfToken();

      const respuesta = await axios.post(
          
        "/sistema_asistencia/app/endpoints/semestres/inicializar.php",
        {
          id_semestre: idSemestre,
        },
        {
          headers: {
            "X-CSRF-Token": token,
          },
        }
      );

      if (respuesta.data.success) {
        await Swal.fire({
          icon: "success",
          title: "Semestre activado",
          text: respuesta.data.mensaje,
          confirmButtonText: "Aceptar",
        });

        window.location.href =
          "/sistema_asistencia/public/asistencia/panelConfiguracion.php?inicio=exito";
      } else {
        Swal.fire({
          icon: "warning",
          title: "No se pudo iniciar",
          text:
            respuesta.data.mensaje ?? "No fue posible activar el semestre.",
          confirmButtonText: "Entendido",
        });
      }
    } catch (error) {
      const mensaje =
        error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.";

      Swal.fire({
        icon: "error",
        title: "Error",
        text: mensaje,
        confirmButtonText: "Entendido",
      });

      console.error(error);
    }
  }

});