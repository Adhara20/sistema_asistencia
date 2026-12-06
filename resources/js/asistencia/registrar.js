import axios from "axios";
import Swal from "sweetalert2";

// Obtener el campo y el botón de la pantalla de asistencia.
const campoCodigo = document.querySelector("#codigo");
const botonRegistrar = document.querySelector("#btnRegistrar");

// Obtener el token CSRF generado por PHP.
const token = document.querySelector("#csrf_token")?.value;

// Direcciones de los endpoints.
const urlConsultar =
  "/sistema_asistencia/app/endpoints/asistencia/consultar.php";

const urlRegistrar =
  "/sistema_asistencia/app/endpoints/asistencia/registrar.php";

// Escuchar el clic del botón.
botonRegistrar.addEventListener("click", async () => {
  const codigo = campoCodigo.value.trim();

  // 1. Validaciones básicas.
  if (codigo === "") {
    Swal.fire({
      icon: "warning",
      title: "Campo obligatorio",
      text: "Ingresa el número de empleado.",
      confirmButtonText: "Entendido",
    });

    campoCodigo.focus();
    return;
  }

  if (codigo.length > 10) {
    Swal.fire({
      icon: "warning",
      title: "Código inválido",
      text: "El código no puede superar los 10 caracteres.",
      confirmButtonText: "Entendido",
    });

    campoCodigo.focus();
    return;
  }

  if (!token) {
    Swal.fire({
      icon: "error",
      title: "Error de seguridad",
      text: "No se encontró el token de seguridad. Recarga la página.",
      confirmButtonText: "Entendido",
    });

    return;
  }

  // Preparar los datos que recibirán los endpoints.
  const datos = new FormData();
  datos.append("codigo", codigo);

  try {
    botonRegistrar.disabled = true;

    // 2. Consultar qué acción corresponde.
    const respuestaConsulta = await axios.post(urlConsultar, datos, {
      headers: {
        "X-CSRF-Token": token,
      },
    });

    const consulta = respuestaConsulta.data.datos;

    // 3. Si ya completó su asistencia, no continuar.
    if (consulta.accion === "no_disponible") {
      await Swal.fire({
        icon: "info",
        title: "Asistencia de día completada.",
        text: consulta.mensaje,
        confirmButtonText: "Aceptar",
      });

      campoCodigo.value = "";
      campoCodigo.focus();
      return;
    }

    // Comprobar que el servidor devolvió una acción reconocida.
    if (!["entrada", "salida"].includes(consulta.accion)) {
      throw new Error("El servidor devolvió una acción desconocida.");
    }

    // 4. Pedir confirmación antes de registrar.
    const confirmacion = await Swal.fire({
      icon: "question",
      title:
        consulta.accion === "entrada"
          ? "¿Confirmas registrar tu entrada?"
          : "¿Confirmas registrar tu salida?",
      text: consulta.mensaje,
      showCancelButton: true,
      confirmButtonText: "Sí, confirmar",
      cancelButtonText: "Cancelar",
      reverseButtons: true,
    });

    // Si cancela, no se llama al endpoint de registro.
    if (!confirmacion.isConfirmed) {
      return;
    }

    // 5. Registrar la asistencia después de confirmar.
    const respuestaRegistro = await axios.post(urlRegistrar, datos, {
      headers: {
        "X-CSRF-Token": token,
      },
    });

    const resultado = respuestaRegistro.data.datos;

    // 6. Mostrar el resultado real del registro.
    await Swal.fire({
      icon: "success",
      title:
        resultado.accion === "entrada"
          ? "Entrada registrada"
          : "Salida registrada",
      text: resultado.mensaje,
      confirmButtonText: "Aceptar",
    });

    // Limpiar el campo después del registro exitoso.
    campoCodigo.value = "";
    campoCodigo.focus();
  } catch (error) {
    const mensaje =
      error.response?.data?.mensaje ??
      (error.response
        ? `El servidor respondió con el error HTTP ${error.response.status}.`
        : "No se pudo conectar con el servidor.");

    Swal.fire({
      icon: "error",
      title: "No se pudo procesar la asistencia",
      text: mensaje,
      confirmButtonText: "Entendido",
    });

    console.error("Error de asistencia:", error);
  } finally {
    botonRegistrar.disabled = false;
  }
});
